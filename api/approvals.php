<?php
/**
 * Wuludebrihan Sunday School Management System
 * Approvals API — sensitive change requests and leave approvals
 */

require_once __DIR__ . '/../app/config/bootstrap.php';

use App\Middleware\Auth;
use App\Helpers\ResponseHelper;
use App\Config\Database;
use App\Services\AuthService;

header('Content-Type: application/json; charset=utf-8');

$user   = Auth::requireLogin();
$db     = Database::getInstance()->getConnection();
$action = $_GET['action'] ?? 'list';
$input  = json_decode(file_get_contents('php://input'), true) ?? $_POST;

try {
    switch ($action) {
        case 'list':
            handleList($db);
            break;
        case 'request_change':
            handleRequestChange($db, $input, $user);
            break;
        case 'approve':
            handleApprove($db, $input, $user);
            break;
        case 'reject':
            handleReject($db, $input, $user);
            break;
        default:
            ResponseHelper::notFound("Unknown action: {$action}");
    }
} catch (\Exception $e) {
    error_log("Approvals API Error: " . $e->getMessage());
    ResponseHelper::error('An error occurred', 500);
}

function handleList($db) {
    $status = $_GET['status'] ?? 'PENDING';
    $stmt = $db->prepare("SELECT scr.*, m.full_name AS member_name
        FROM sensitive_change_requests scr
        LEFT JOIN members m ON m.id = scr.member_id
        WHERE scr.status=?
        ORDER BY scr.requested_at DESC");
    $stmt->execute([$status]);
    ResponseHelper::success(['requests' => $stmt->fetchAll()], 'Requests retrieved');
}

function handleRequestChange($db, $input, $user) {
    $memberId = trim($input['member_id'] ?? '');
    $fieldKey = trim($input['field_key'] ?? '');
    $newValue = trim($input['new_value'] ?? '');
    $reason   = trim($input['reason'] ?? '');
    $labelAm  = trim($input['field_label_am'] ?? '');
    $labelEn  = trim($input['field_label_en'] ?? '');

    if (!$memberId || !$fieldKey || !$newValue || !$reason) {
        ResponseHelper::validationError(['fields' => 'All fields are required']);
    }

    // Auto-map labels if empty
    if (!$labelAm) {
        $labelMap = [
            'full_name'      => ['ሙሉ ስም', 'Full Name'],
            'christian_name' => ['የክርስትና ስም', 'Christian Name'],
            'fayda_id'       => ['የፋይዳ ቁጥር (Fayda ID)', 'Fayda ID'],
            'phone'          => ['ስልክ ቁጥር', 'Phone Number'],
            'department'     => ['የአገልግሎት ክፍል', 'Department'],
            'clergy_rank'    => ['የክህነት ማዕረግ', 'Clergy Rank'],
            'status'         => ['የአባልነት ሁኔታ', 'Membership Status'],
            'blood_type'     => ['የደም ዓይነት', 'Blood Type'],
            'dob_eth'        => ['የትውልድ ዘመን', 'Date of Birth']
        ];
        if (isset($labelMap[$fieldKey])) {
            $labelAm = $labelMap[$fieldKey][0];
            $labelEn = $labelMap[$fieldKey][1];
        } else {
            // Check form_fields table
            $ffStmt = $db->prepare('SELECT label_am, label_en FROM form_fields WHERE field_key=? LIMIT 1');
            $ffStmt->execute([$fieldKey]);
            if ($ff = $ffStmt->fetch()) {
                $labelAm = $ff['label_am'];
                $labelEn = $ff['label_en'];
            } else {
                $labelAm = $fieldKey;
                $labelEn = $fieldKey;
            }
        }
    }

    // Check member exists
    $stmt = $db->prepare('SELECT id FROM members WHERE id=?');
    $stmt->execute([$memberId]);
    if (!$stmt->fetch()) ResponseHelper::notFound('Member not found');

    $reqId = 'REQ-' . strtoupper(substr(uniqid(), -6));
    $stmt2 = $db->prepare("INSERT INTO sensitive_change_requests
        (id, member_id, field_key, field_label_am, field_label_en, old_value, new_value, reason, requested_by, status)
        VALUES (?,?,?,?,?,?,?,?,?,'PENDING')");
    $stmt2->execute([$reqId, $memberId, $fieldKey, $labelAm, $labelEn, $input['old_value'] ?? '', $newValue, $reason, $user['user_id']]);

    // Create notification
    $db->prepare("INSERT INTO notifications (type, title, message, reference_id) VALUES ('sensitive_change','አዲስ የለውጥ ጥያቄ',?,?)")
       ->execute(["አዲስ ጥንቃቄ የሚሻ ለውጥ ጥያቄ ቀረበ ({$labelAm}) ለ {$memberId}", $reqId]);

    (new AuthService())->logAudit('SENSITIVE_CHANGE_REQUEST', $user['user_id'], $user['user_role'],
        "Sensitive change request: {$fieldKey} for {$memberId}", $_SERVER['REMOTE_ADDR'] ?? 'unknown', $reqId);

    ResponseHelper::success(['id' => $reqId], 'Request submitted', 201);
}

function handleApprove($db, $input, $user) {
    if ($user['user_role'] !== 'ADMIN') {
        ResponseHelper::forbidden('Only administrators can approve requests');
    }
    $reqId = trim($input['request_id'] ?? '');
    if (!$reqId) ResponseHelper::error('Request ID required', 400);

    // Load request
    $stmt = $db->prepare('SELECT * FROM sensitive_change_requests WHERE id=? AND status=?');
    $stmt->execute([$reqId, 'PENDING']);
    $req = $stmt->fetch();
    if (!$req) ResponseHelper::notFound('Pending request not found');

    // Apply the change safely
    $cols = $db->query("DESCRIBE members")->fetchAll(\PDO::FETCH_COLUMN);
    if (in_array($req['field_key'], $cols)) {
        $db->prepare("UPDATE members SET `{$req['field_key']}`=?, updated_at=NOW() WHERE id=?")
           ->execute([$req['new_value'], $req['member_id']]);
    }

    // Mark approved
    $db->prepare("UPDATE sensitive_change_requests SET status='APPROVED', reviewed_by=?, reviewed_at=NOW() WHERE id=?")
       ->execute([$user['user_id'], $reqId]);

    (new AuthService())->logAudit('SENSITIVE_CHANGE_APPROVED', $user['user_id'], $user['user_role'],
        "Approved change: {$req['field_key']} for {$req['member_id']}", $_SERVER['REMOTE_ADDR'] ?? 'unknown', $reqId);

    ResponseHelper::success(null, 'Change approved and applied');
}

function handleReject($db, $input, $user) {
    if ($user['user_role'] !== 'ADMIN') {
        ResponseHelper::forbidden('Only administrators can reject requests');
    }
    $reqId = trim($input['request_id'] ?? '');
    $note  = trim($input['note'] ?? '');
    if (!$reqId) ResponseHelper::error('Request ID required', 400);

    $db->prepare("UPDATE sensitive_change_requests SET status='REJECTED', reviewed_by=?, reviewed_at=NOW(), review_note=? WHERE id=? AND status='PENDING'")
       ->execute([$user['user_id'], $note, $reqId]);

    (new AuthService())->logAudit('SENSITIVE_CHANGE_REJECTED', $user['user_id'], $user['user_role'],
        "Rejected change request: {$reqId}", $_SERVER['REMOTE_ADDR'] ?? 'unknown', $reqId);

    ResponseHelper::success(null, 'Request rejected');
}
