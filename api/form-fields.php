<?php
/**
 * Wuludebrihan Sunday School Management System
 * Form Fields API — CRUD for configurable registration form fields
 * Administrator only
 */

require_once __DIR__ . '/../app/config/bootstrap.php';

use App\Middleware\Auth;
use App\Helpers\ResponseHelper;
use App\Config\Database;
use App\Services\AuthService;

header('Content-Type: application/json; charset=utf-8');

$user = Auth::requireLogin();
if ($user['user_role'] !== 'ADMIN') {
    ResponseHelper::forbidden('Administrator access required');
}

$db     = Database::getInstance()->getConnection();
$action = $_GET['action'] ?? 'list';
$input  = json_decode(file_get_contents('php://input'), true) ?? $_POST;

try {
    switch ($action) {
        case 'list':
            handleList($db);
            break;
        case 'create':
            handleCreate($db, $input, $user);
            break;
        case 'update':
            handleUpdate($db, $input, $user);
            break;
        case 'toggle':
            handleToggle($db, $input, $user);
            break;
        case 'delete':
            handleDelete($db, $input, $user);
            break;
        default:
            ResponseHelper::notFound("Unknown action: {$action}");
    }
} catch (\Exception $e) {
    error_log("Form Fields API Error: " . $e->getMessage());
    ResponseHelper::error('An error occurred', 500);
}

function handleList($db) {
    $section = $_GET['section'] ?? '';
    $sql  = 'SELECT * FROM form_fields' . ($section ? ' WHERE section=?' : '') . ' ORDER BY display_order';
    $stmt = $db->prepare($sql);
    $stmt->execute($section ? [$section] : []);
    ResponseHelper::success(['fields' => $stmt->fetchAll()], 'Fields retrieved');
}

function handleCreate($db, $input, $user) {
    // Validate
    $key     = trim($input['field_key'] ?? '');
    $labelAm = trim($input['label_am'] ?? '');
    $labelEn = trim($input['label_en'] ?? '');
    $section = trim($input['section'] ?? '');

    if (!$key || !$labelAm || !$labelEn || !$section) {
        ResponseHelper::validationError(['fields' => 'field_key, label_am, label_en, section are required']);
    }

    // Auto-generate key if not provided or sanitize
    $key = preg_replace('/[^a-zA-Z0-9_]/', '', $key);
    if (!$key) {
        ResponseHelper::validationError(['field_key' => 'Invalid field key']);
    }

    // Check unique
    $stmt = $db->prepare('SELECT id FROM form_fields WHERE field_key=?');
    $stmt->execute([$key]);
    if ($stmt->fetch()) {
        ResponseHelper::error("Field key '{$key}' already exists", 409);
    }

    // Get max order
    $stmt2 = $db->query('SELECT MAX(display_order) AS mx FROM form_fields');
    $maxOrder = (int)($stmt2->fetch()['mx'] ?? 0) + 1;

    $stmt3 = $db->prepare("INSERT INTO form_fields
        (field_key, section, label_am, label_en, field_type, options_json, placeholder, default_value,
         col_span, is_required, show_in_table, is_sensitive, is_core, is_active, display_order)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,0,1,?)");

    $stmt3->execute([
        $key,
        $section,
        $labelAm,
        $labelEn,
        trim($input['field_type'] ?? 'text'),
        $input['options_json'] ?? null,
        trim($input['placeholder'] ?? '') ?: null,
        trim($input['default_value'] ?? '') ?: null,
        trim($input['col_span'] ?? 'col-md-4'),
        (int)($input['is_required'] ?? 0),
        (int)($input['show_in_table'] ?? 0),
        (int)($input['is_sensitive'] ?? 0),
        $maxOrder
    ]);

    $newId = $db->lastInsertId();

    (new AuthService())->logAudit('FORM_FIELD_CREATE', $user['user_id'], $user['user_role'],
        "New form field created: {$key} ({$labelAm})", $_SERVER['REMOTE_ADDR'] ?? 'unknown', $key);

    ResponseHelper::success(['id' => $newId, 'field_key' => $key], 'Field created', 201);
}

function handleUpdate($db, $input, $user) {
    $id = (int)($input['id'] ?? 0);
    if (!$id) ResponseHelper::error('Field ID required', 400);

    // Prevent editing core fields' key
    $check = $db->prepare('SELECT is_core, field_key FROM form_fields WHERE id=?');
    $check->execute([$id]);
    $existing = $check->fetch();
    if (!$existing) ResponseHelper::notFound('Field not found');

    $sets   = [];
    $params = [];
    $allowed = ['section','label_am','label_en','field_type','options_json',
                'placeholder','default_value','col_span','is_required','show_in_table','is_sensitive'];

    foreach ($allowed as $col) {
        if (array_key_exists($col, $input)) {
            $sets[]   = "{$col}=?";
            $params[] = $input[$col];
        }
    }

    if (empty($sets)) ResponseHelper::error('Nothing to update', 400);

    $sets[]   = 'updated_at=NOW()';
    $params[] = $id;

    $db->prepare('UPDATE form_fields SET ' . implode(',', $sets) . ' WHERE id=?')
       ->execute($params);

    (new AuthService())->logAudit('FORM_FIELD_UPDATE', $user['user_id'], $user['user_role'],
        "Form field updated: {$existing['field_key']}", $_SERVER['REMOTE_ADDR'] ?? 'unknown');

    ResponseHelper::success(null, 'Field updated');
}

function handleToggle($db, $input, $user) {
    $id     = (int)($input['id'] ?? 0);
    $enable = (int)($input['is_active'] ?? 1);
    if (!$id) ResponseHelper::error('Field ID required', 400);

    // Prevent disabling core fields
    $check = $db->prepare('SELECT is_core, field_key FROM form_fields WHERE id=?');
    $check->execute([$id]);
    $f = $check->fetch();
    if (!$f) ResponseHelper::notFound('Field not found');
    if ($f['is_core']) ResponseHelper::forbidden('Core fields cannot be deactivated');

    $db->prepare('UPDATE form_fields SET is_active=?, updated_at=NOW() WHERE id=?')
       ->execute([$enable, $id]);

    (new AuthService())->logAudit('FORM_FIELD_TOGGLE', $user['user_id'], $user['user_role'],
        "Form field " . ($enable ? 'enabled' : 'disabled') . ": {$f['field_key']}", $_SERVER['REMOTE_ADDR'] ?? 'unknown');

    ResponseHelper::success(null, 'Field ' . ($enable ? 'enabled' : 'disabled'));
}

function handleDelete($db, $input, $user) {
    $id = (int)($input['id'] ?? 0);
    $key = trim($input['field_key'] ?? '');
    if (!$id && !$key) ResponseHelper::error('Field ID or Key required', 400);

    if ($id) {
        $stmt = $db->prepare('SELECT id, is_core, field_key, label_am FROM form_fields WHERE id=?');
        $stmt->execute([$id]);
    } else {
        $stmt = $db->prepare('SELECT id, is_core, field_key, label_am FROM form_fields WHERE field_key=?');
        $stmt->execute([$key]);
    }
    $f = $stmt->fetch();
    if (!$f) ResponseHelper::notFound('Field not found');
    if ($f['is_core']) ResponseHelper::forbidden('Core fields cannot be deleted');

    $db->prepare('DELETE FROM form_fields WHERE id=?')->execute([$f['id']]);

    (new AuthService())->logAudit('FORM_FIELD_DELETE', $user['user_id'], $user['user_role'],
        "Form field deleted: {$f['field_key']} ({$f['label_am']})", $_SERVER['REMOTE_ADDR'] ?? 'unknown', $f['field_key']);

    ResponseHelper::success(null, 'Field deleted successfully');
}
