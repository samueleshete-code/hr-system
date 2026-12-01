<?php
/**
 * Wuludebrihan Sunday School Management System
 * Visitors Management & Activity Logging API
 *
 * Admin-only endpoints for creating and controlling Visitor accounts,
 * plus authenticated activity logging for Visitor attendance viewing/downloads.
 */

require_once __DIR__ . '/../app/config/bootstrap.php';

use App\Config\Database;
use App\Middleware\Auth;
use App\Helpers\ResponseHelper;
use App\Services\AuthService;

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'list';
$id     = $_GET['id'] ?? null;

$authService = new AuthService();
$authService->ensureVisitorsTable();

try {
    // Authenticated Visitor/User activity logging endpoint
    if ($method === 'POST' && $action === 'log-activity') {
        $user = Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        handleLogVisitorActivity($user, $authService, $input);
        exit;
    }

    // All management endpoints are strictly Admin-only
    $admin = Auth::requireAdmin();
    $db    = Database::getInstance()->getConnection();

    switch ($method) {
        case 'GET':
            if ($action === 'list') {
                handleListVisitors($db);
            } else {
                ResponseHelper::notFound("Action not found: $action");
            }
            break;

        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            switch ($action) {
                case 'create':
                    handleCreateVisitor($db, $authService, $admin, $input);
                    break;
                case 'update':
                    handleUpdateVisitor($db, $authService, $admin, $input);
                    break;
                case 'toggle_activity':
                    handleToggleVisitorActivity($db, $authService, $admin, $input);
                    break;
                case 'reset_password':
                    handleResetVisitorPassword($db, $authService, $admin, $input);
                    break;
                default:
                    ResponseHelper::notFound("Action not found: $action");
            }
            break;

        case 'DELETE':
            if ($action === 'delete') {
                handleDeleteVisitor($db, $authService, $admin, $id);
            } else {
                ResponseHelper::notFound("Action not found: $action");
            }
            break;

        default:
            ResponseHelper::error('Method not allowed', 405);
    }
} catch (\Throwable $e) {
    error_log("Visitors API Error: " . $e->getMessage());
    ResponseHelper::error('An error occurred: ' . $e->getMessage(), 500);
}

function handleListVisitors(\PDO $db): void
{
    $visitors = $db->query("SELECT id, full_name, username, phone, notes, status, can_view_attendance, can_download_report, last_login_at, created_at, updated_at FROM visitors ORDER BY FIELD(status,'Active','Inactive'), full_name ASC")->fetchAll();
    $logs = $db->query("SELECT * FROM audit_logs WHERE actor_role = 'VISITOR' ORDER BY created_at DESC LIMIT 60")->fetchAll();

    ResponseHelper::success([
        'visitors' => $visitors ?: [],
        'logs'     => $logs ?: [],
    ], 'Visitors retrieved', 200);
}

function handleCreateVisitor(\PDO $db, AuthService $authService, array $admin, array $input): void
{
    $fullName = trim((string)($input['full_name'] ?? ''));
    $username = trim((string)($input['username'] ?? ''));
    $phone    = trim((string)($input['phone'] ?? ''));
    $notes    = trim((string)($input['notes'] ?? ''));
    $password = (string)($input['password'] ?? '');
    $canView   = isset($input['can_view_attendance']) ? (int)((bool)$input['can_view_attendance']) : 1;
    $canDl     = isset($input['can_download_report']) ? (int)((bool)$input['can_download_report']) : 1;
    $rawStatus = (string)($input['status'] ?? 'Active');
    $status    = in_array($rawStatus, ['Active', 'Inactive'], true) ? $rawStatus : 'Active';

    if ($fullName === '' || $username === '' || $password === '') {
        ResponseHelper::error('Full name, username, and password are required', 400);
    }
    if (strlen($username) < 3) {
        ResponseHelper::error('Username must be at least 3 characters', 400);
    }
    if (strlen($password) < 6) {
        ResponseHelper::error('Password must be at least 6 characters', 400);
    }

    // Check username uniqueness across visitors (and avoid collision with admin/hr emails)
    $chk = $db->prepare("SELECT id FROM visitors WHERE LOWER(username) = LOWER(?) LIMIT 1");
    $chk->execute([$username]);
    if ($chk->fetch()) {
        ResponseHelper::error('That username is already in use by another visitor', 400);
    }

    $visitorId = 'VIS-' . date('YmdHis') . '-' . random_int(100, 999);
    $hash = $authService->hashPassword($password);

    $stmt = $db->prepare("INSERT INTO visitors (id, full_name, username, phone, notes, password_hash, status, can_view_attendance, can_download_report, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $visitorId,
        $fullName,
        $username,
        $phone ?: null,
        $notes ?: null,
        $hash,
        $status,
        $canView,
        $canDl,
        $admin['user_id'] ?? 'ADMIN',
    ]);

    $authService->logAudit(
        'VISITOR_CREATED',
        $admin['user_id'],
        'ADMIN',
        "Admin created Visitor account: {$fullName} ({$username})",
        $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        $visitorId
    );

    ResponseHelper::success(['id' => $visitorId], 'Visitor created successfully', 201);
}

function handleUpdateVisitor(\PDO $db, AuthService $authService, array $admin, array $input): void
{
    $visitorId = trim((string)($input['visitor_id'] ?? $input['id'] ?? ''));
    $fullName  = trim((string)($input['full_name'] ?? ''));
    $username  = trim((string)($input['username'] ?? ''));
    $phone     = trim((string)($input['phone'] ?? ''));
    $notes     = trim((string)($input['notes'] ?? ''));
    $rawStatus = (string)($input['status'] ?? 'Active');
    $status    = in_array($rawStatus, ['Active', 'Inactive'], true) ? $rawStatus : 'Active';
    $canView   = isset($input['can_view_attendance']) ? (int)((bool)$input['can_view_attendance']) : 1;
    $canDl     = isset($input['can_download_report']) ? (int)((bool)$input['can_download_report']) : 1;
    $newPass   = (string)($input['new_password'] ?? '');

    if ($visitorId === '' || $fullName === '' || $username === '') {
        ResponseHelper::error('visitor_id, full_name, and username are required', 400);
    }
    if (strlen($username) < 3) {
        ResponseHelper::error('Username must be at least 3 characters', 400);
    }

    $chk = $db->prepare("SELECT id FROM visitors WHERE id = ?");
    $chk->execute([$visitorId]);
    if (!$chk->fetch()) {
        ResponseHelper::notFound('Visitor not found');
    }

    $dup = $db->prepare("SELECT id FROM visitors WHERE LOWER(username) = LOWER(?) AND id != ?");
    $dup->execute([$username, $visitorId]);
    if ($dup->fetch()) {
        ResponseHelper::error('Username is already used by another visitor', 400);
    }

    $sets   = ['full_name=?', 'username=?', 'phone=?', 'notes=?', 'status=?', 'can_view_attendance=?', 'can_download_report=?', 'updated_at=NOW()'];
    $params = [$fullName, $username, $phone ?: null, $notes ?: null, $status, $canView, $canDl];

    if ($newPass !== '') {
        if (strlen($newPass) < 6) {
            ResponseHelper::error('New password must be at least 6 characters', 400);
        }
        $sets[]   = 'password_hash=?';
        $params[] = $authService->hashPassword($newPass);
    }

    $params[] = $visitorId;
    $db->prepare("UPDATE visitors SET " . implode(', ', $sets) . " WHERE id = ?")->execute($params);

    $authService->logAudit(
        'VISITOR_UPDATED',
        $admin['user_id'],
        'ADMIN',
        "Admin updated Visitor: {$fullName} ({$username}) [Status: {$status}, View: {$canView}, Download: {$canDl}]" . ($newPass !== '' ? ' + password reset' : ''),
        $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        $visitorId
    );

    ResponseHelper::success(null, 'Visitor updated successfully', 200);
}

function handleToggleVisitorActivity(\PDO $db, AuthService $authService, array $admin, array $input): void
{
    $visitorId = trim((string)($input['visitor_id'] ?? ''));
    $field     = trim((string)($input['field'] ?? ''));
    $value     = $input['value'] ?? null;

    if ($visitorId === '' || !in_array($field, ['status', 'can_view_attendance', 'can_download_report'], true)) {
        ResponseHelper::error('Invalid visitor_id or field', 400);
    }

    $stmt = $db->prepare("SELECT id, full_name, username FROM visitors WHERE id = ?");
    $stmt->execute([$visitorId]);
    $visitor = $stmt->fetch();
    if (!$visitor) {
        ResponseHelper::notFound('Visitor not found');
    }

    if ($field === 'status') {
        $val = ($value === 'Active') ? 'Active' : 'Inactive';
    } else {
        $val = ((int)$value === 1 || $value === true) ? 1 : 0;
    }

    $db->prepare("UPDATE visitors SET {$field} = ?, updated_at = NOW() WHERE id = ?")->execute([$val, $visitorId]);

    $authService->logAudit(
        'VISITOR_CONTROL',
        $admin['user_id'],
        'ADMIN',
        "Admin changed Visitor {$visitor['full_name']} ({$visitor['username']}) {$field} -> {$val}",
        $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        $visitorId
    );

    ResponseHelper::success(['field' => $field, 'value' => $val], 'Visitor setting updated', 200);
}

function handleResetVisitorPassword(\PDO $db, AuthService $authService, array $admin, array $input): void
{
    $visitorId   = trim((string)($input['visitor_id'] ?? ''));
    $newPassword = (string)($input['new_password'] ?? '');

    if ($visitorId === '' || $newPassword === '') {
        ResponseHelper::error('visitor_id and new_password are required', 400);
    }
    if (strlen($newPassword) < 6) {
        ResponseHelper::error('Password must be at least 6 characters', 400);
    }

    $stmt = $db->prepare("SELECT id, full_name, username FROM visitors WHERE id = ?");
    $stmt->execute([$visitorId]);
    $visitor = $stmt->fetch();
    if (!$visitor) {
        ResponseHelper::notFound('Visitor not found');
    }

    $hash = $authService->hashPassword($newPassword);
    $db->prepare("UPDATE visitors SET password_hash = ?, updated_at = NOW() WHERE id = ?")->execute([$hash, $visitorId]);

    $authService->logAudit(
        'VISITOR_PASSWORD_RESET',
        $admin['user_id'],
        'ADMIN',
        "Admin reset password for Visitor: {$visitor['full_name']} ({$visitor['username']})",
        $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        $visitorId
    );

    ResponseHelper::success(null, 'Visitor password reset successfully', 200);
}

function handleDeleteVisitor(\PDO $db, AuthService $authService, array $admin, ?string $id): void
{
    if (!$id) {
        ResponseHelper::error('Visitor ID is required', 400);
    }

    $stmt = $db->prepare("SELECT id, full_name, username FROM visitors WHERE id = ?");
    $stmt->execute([$id]);
    $visitor = $stmt->fetch();
    if (!$visitor) {
        ResponseHelper::notFound('Visitor not found');
    }

    $db->prepare("DELETE FROM visitors WHERE id = ?")->execute([$id]);

    $authService->logAudit(
        'VISITOR_DELETED',
        $admin['user_id'],
        'ADMIN',
        "Admin deleted Visitor account: {$visitor['full_name']} ({$visitor['username']})",
        $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        $id
    );

    ResponseHelper::success(null, 'Visitor deleted successfully', 200);
}

function handleLogVisitorActivity(array $user, AuthService $authService, array $input): void
{
    $actionType = trim((string)($input['activity'] ?? 'VISITOR_ATTENDANCE_ACTION'));
    $allowed = [
        'VISITOR_VIEW_ATTENDANCE',
        'VISITOR_VIEW_PROFILE',
        'VISITOR_DOWNLOAD_REPORT',
        'VISITOR_PRINT_REPORT',
    ];
    if (!in_array($actionType, $allowed, true)) {
        $actionType = 'VISITOR_VIEW_ATTENDANCE';
    }
    $details = trim((string)($input['details'] ?? 'Visitor viewed attendance data'));
    $refId   = !empty($input['reference_id']) ? trim((string)$input['reference_id']) : null;

    $authService->logAudit(
        $actionType,
        $user['user_id'],
        $user['user_role'],
        $details,
        $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        $refId
    );

    ResponseHelper::success(null, 'Activity logged', 200);
}
