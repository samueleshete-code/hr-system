<?php
/**
 * Wuludebrihan Sunday School Management System
 * HR Officers Management API
 * 
 * Admin-only endpoints for managing HR staff accounts and permissions
 */

require_once __DIR__ . '/../app/config/bootstrap.php';

use App\Config\Database;
use App\Middleware\Auth;
use App\Helpers\ResponseHelper;
use App\Services\AuthService;

header('Content-Type: application/json; charset=utf-8');

// Require admin role
$user = Auth::requireAdmin();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

try {
    switch ($method) {
        case 'GET':
            handleGet($action, $id);
            break;
        
        case 'POST':
            handlePost($action);
            break;
        
        case 'PUT':
            handlePut($action, $id);
            break;
        
        case 'DELETE':
            handleDelete($action, $id);
            break;
        
        default:
            ResponseHelper::error('Method not allowed', 405);
    }
} catch (Exception $e) {
    error_log("HR Officers API Error: " . $e->getMessage());
    ResponseHelper::error('An error occurred', 500);
}

/**
 * GET requests
 */
function handleGet($action, $id)
{
    $db = Database::getInstance()->getConnection();

    switch ($action) {
        case 'list':
            handleListHR($db);
            break;
        
        case 'single':
            handleGetHR($db, $id);
            break;
        
        case 'permissions':
            handleGetHRPermissions($db, $id);
            break;
        
        default:
            ResponseHelper::notFound("Action not found: $action");
    }
}

/**
 * List all HR officers
 */
function handleListHR($db)
{
    $sql = "SELECT id, full_name, phone, department, email, status, created_at 
            FROM hr_officers 
            ORDER BY full_name";
    
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $officers = $stmt->fetchAll();
    
    ResponseHelper::success(['officers' => $officers, 'count' => count($officers)], 'HR officers retrieved', 200);
}

/**
 * Get single HR officer
 */
function handleGetHR($db, $id)
{
    if (!$id) {
        ResponseHelper::error('HR officer ID is required', 400);
    }

    $sql = "SELECT id, full_name, phone, department, email, status, created_at, updated_at 
            FROM hr_officers 
            WHERE id = ?";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$id]);
    $officer = $stmt->fetch();
    
    if (!$officer) {
        ResponseHelper::notFound('HR officer not found');
    }
    
    ResponseHelper::success(['officer' => $officer], 'HR officer retrieved', 200);
}

/**
 * Get HR officer permissions
 */
function handleGetHRPermissions($db, $id)
{
    if (!$id) {
        ResponseHelper::error('HR officer ID is required', 400);
    }

    $sql = "SELECT permission_key, permission_label_am, permission_label_en, enabled 
            FROM hr_permissions 
            WHERE hr_officer_id = ?";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$id]);
    $permissions = $stmt->fetchAll();
    
    ResponseHelper::success(['permissions' => $permissions], 'Permissions retrieved', 200);
}

/**
 * POST requests
 */
function handlePost($action)
{
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    
    switch ($action) {
        case 'create':
            handleCreateHR($input);
            break;
        
        case 'update_permission':
            handleUpdatePermission($input);
            break;

        case 'update_admin':
            handleUpdateAdmin($input);
            break;

        case 'update_hr_full':
            handleUpdateHrFull($input);
            break;

        case 'change_password':
            handleChangeAdminPassword($input);
            break;

        case 'reset_hr_password':
            handleResetHrPassword($input);
            break;
        
        default:
            ResponseHelper::notFound("Action not found: $action");
    }
}

/**
 * Update a single HR permission toggle
 */
function handleUpdatePermission($input)
{
    $db       = Database::getInstance()->getConnection();
    $hrId     = trim($input['hr_officer_id'] ?? '');
    $permKey  = trim($input['permission_key'] ?? '');
    $enabled  = (int)($input['enabled'] ?? 0);

    if (!$hrId || !$permKey) {
        ResponseHelper::error('hr_officer_id and permission_key required', 400);
    }

    $stmt = $db->prepare("UPDATE hr_permissions SET enabled=? WHERE hr_officer_id=? AND permission_key=?");
    $stmt->execute([$enabled, $hrId, $permKey]);

    ResponseHelper::success(null, 'Permission updated');
}

/**
 * Update admin name/phone/title
 */
function handleUpdateAdmin($input)
{
    $db        = Database::getInstance()->getConnection();
    $fullName  = trim($input['full_name'] ?? '');
    $phone     = trim($input['phone'] ?? '');
    $title     = trim($input['title'] ?? '');

    if (!$fullName || !$phone) {
        ResponseHelper::error('full_name and phone required', 400);
    }

    $db->prepare("UPDATE admin_accounts SET full_name=?, phone=?, title=?, updated_at=NOW()")
       ->execute([$fullName, $phone, $title]);

    // Also update session name
    $_SESSION['user_name']  = $fullName;
    $_SESSION['user_phone'] = $phone;

    ResponseHelper::success(null, 'Admin info updated');
}

/**
 * Create new HR officer
 */
function handleCreateHR($input)
{
    $db = Database::getInstance()->getConnection();

    // Validate input
    $fullName = trim($input['full_name'] ?? '');
    $phone = trim($input['phone'] ?? '');
    $email = trim($input['email'] ?? '');
    $department = trim($input['department'] ?? '');
    $password = $input['password'] ?? '';

    $errors = [];
    if (!$fullName) $errors['full_name'] = 'Full name is required';
    if (!$phone) $errors['phone'] = 'Phone is required';
    if (!$email) $errors['email'] = 'Email is required';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Invalid email format';
    if (!$department) $errors['department'] = 'Department is required';
    if (!$password) $errors['password'] = 'Password is required';
    elseif (strlen($password) < 12) $errors['password'] = 'Password must be at least 12 characters';

    if (!empty($errors)) {
        ResponseHelper::validationError($errors, 'Validation failed');
    }

    // Check if email already exists
    $sql = "SELECT id FROM hr_officers WHERE email = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        ResponseHelper::error('Email already exists', 400);
    }

    // Generate HR officer ID
    $hrId = 'HR-' . date('YmdHis') . '-' . random_int(1000, 9999);

    // Hash password
    $authService = new AuthService();
    $passwordHash = $authService->hashPassword($password);

    // Create HR officer
    $sql = "INSERT INTO hr_officers (id, full_name, phone, email, password_hash, department, status, created_by)
            VALUES (?, ?, ?, ?, ?, ?, 'Active', ?)";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$hrId, $fullName, $phone, $email, $passwordHash, $department, $_SESSION['user_id']]);

    // Initialize default permissions (all disabled)
    $defaultPermissions = [
        'members.view' => 'View Members',
        'members.create' => 'Register Members',
        'members.edit' => 'Edit Members',
        'members.export' => 'Export Members',
        'leaves.view' => 'View Leave Requests',
        'leaves.approve' => 'Approve Leave Requests',
        'documents.upload' => 'Upload Documents',
        'documents.download' => 'Download Documents',
        'reports.export' => 'Export Reports'
    ];

    foreach ($defaultPermissions as $key => $label) {
        $sql = "INSERT INTO hr_permissions (hr_officer_id, permission_key, permission_label_en, enabled)
                VALUES (?, ?, ?, 0)";
        $stmt = $db->prepare($sql);
        $stmt->execute([$hrId, $key, $label]);
    }

    ResponseHelper::success(['id' => $hrId], 'HR officer created successfully', 201);
}

/**
 * Update HR officer profile + optionally set a new password (admin use)
 */
function handleUpdateHrFull($input)
{
    $db       = Database::getInstance()->getConnection();
    $hrId     = trim($input['hr_officer_id'] ?? '');
    $fullName = trim($input['full_name'] ?? '');
    $phone    = trim($input['phone'] ?? '');
    $email    = trim($input['email'] ?? '');
    $dept     = trim($input['department'] ?? '');
    $newPass  = $input['new_password'] ?? '';

    if (!$hrId || !$fullName || !$phone) {
        ResponseHelper::error('hr_officer_id, full_name and phone are required', 400);
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        ResponseHelper::error('Invalid email format', 400);
    }

    // Verify officer exists
    $chk = $db->prepare("SELECT id FROM hr_officers WHERE id = ?");
    $chk->execute([$hrId]);
    if (!$chk->fetch()) {
        ResponseHelper::notFound('HR officer not found');
    }

    // Email uniqueness check
    if ($email !== '') {
        $dup = $db->prepare("SELECT id FROM hr_officers WHERE email = ? AND id != ?");
        $dup->execute([$email, $hrId]);
        if ($dup->fetch()) {
            ResponseHelper::error('That email is already used by another HR officer', 400);
        }
    }

    // Build update
    $sets   = ['full_name=?', 'phone=?', 'department=?', 'email=?', 'updated_at=NOW()'];
    $params = [$fullName, $phone, $dept, $email ?: null];

    // Optional password update
    if ($newPass !== '') {
        if (strlen($newPass) < 12) {
            ResponseHelper::error('New password must be at least 12 characters', 400);
        }
        $authService = new AuthService();
        $sets[]      = 'password_hash=?';
        $params[]    = $authService->hashPassword($newPass);
    }

    $params[] = $hrId;
    $db->prepare("UPDATE hr_officers SET " . implode(', ', $sets) . " WHERE id=?")
       ->execute($params);

    $authService = new AuthService();
    $authService->logAudit(
        'HR_OFFICER_UPDATED',
        $_SESSION['user_id'],
        'ADMIN',
        "Admin updated HR officer profile: {$fullName} ({$hrId})" . ($newPass !== '' ? ' + password reset' : ''),
        $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        $hrId
    );

    ResponseHelper::success(null, 'HR officer updated successfully');
}

/**
 * Admin changes own password (requires current password verification)
 */
function handleChangeAdminPassword($input)
{
    $oldPassword = $input['old_password'] ?? '';
    $newPassword = $input['new_password'] ?? '';

    if (!$oldPassword || !$newPassword) {
        ResponseHelper::error('old_password and new_password required', 400);
    }
    if (strlen($newPassword) < 12) {
        ResponseHelper::error('New password must be at least 12 characters', 400);
    }

    $authService = new AuthService();
    $result = $authService->changePassword(
        $_SESSION['user_id'],
        'ADMIN',
        $oldPassword,
        $newPassword
    );

    if ($result['success']) {
        ResponseHelper::success(null, $result['message']);
    } else {
        ResponseHelper::error($result['message'], 400);
    }
}

/**
 * Admin resets an HR officer's password (no old password needed — admin authority)
 */
function handleResetHrPassword($input)
{
    $db        = Database::getInstance()->getConnection();
    $hrId      = trim($input['hr_officer_id'] ?? '');
    $newPassword = $input['new_password'] ?? '';

    if (!$hrId || !$newPassword) {
        ResponseHelper::error('hr_officer_id and new_password required', 400);
    }
    if (strlen($newPassword) < 12) {
        ResponseHelper::error('New password must be at least 12 characters', 400);
    }

    // Verify HR officer exists
    $stmt = $db->prepare("SELECT id, full_name FROM hr_officers WHERE id = ?");
    $stmt->execute([$hrId]);
    $hr = $stmt->fetch();
    if (!$hr) {
        ResponseHelper::notFound('HR officer not found');
    }

    $authService  = new AuthService();
    $newHash      = $authService->hashPassword($newPassword);

    $db->prepare("UPDATE hr_officers SET password_hash = ?, updated_at = NOW() WHERE id = ?")
       ->execute([$newHash, $hrId]);

    $authService->logAudit(
        'PASSWORD_RESET',
        $_SESSION['user_id'],
        'ADMIN',
        "Admin reset password for HR officer: {$hr['full_name']} ({$hrId})",
        $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        $hrId
    );

    ResponseHelper::success(null, "Password reset successfully for {$hr['full_name']}");
}

/**
 * PUT requests
 */
function handlePut($action, $id)
{
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    
    switch ($action) {
        case 'update':
            handleUpdateHR($id, $input);
            break;
        
        case 'update-permissions':
            handleUpdatePermissions($id, $input);
            break;
        
        case 'toggle-status':
            handleToggleStatus($id, $input);
            break;
        
        default:
            ResponseHelper::notFound("Action not found: $action");
    }
}

/**
 * Update HR officer
 */
function handleUpdateHR($id, $input)
{
    if (!$id) {
        ResponseHelper::error('HR officer ID is required', 400);
    }

    $db = Database::getInstance()->getConnection();

    // Check if officer exists
    $sql = "SELECT id FROM hr_officers WHERE id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        ResponseHelper::notFound('HR officer not found');
    }

    // Update fields
    $updates = [];
    $params = [];

    if (isset($input['full_name'])) {
        $updates[] = 'full_name = ?';
        $params[] = trim($input['full_name']);
    }

    if (isset($input['phone'])) {
        $updates[] = 'phone = ?';
        $params[] = trim($input['phone']);
    }

    if (isset($input['email'])) {
        $email = trim($input['email']);
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            ResponseHelper::error('Invalid email format', 400);
        }
        // Check uniqueness (excluding this officer)
        $chk = $db->prepare("SELECT id FROM hr_officers WHERE email = ? AND id != ?");
        $chk->execute([$email, $id]);
        if ($chk->fetch()) {
            ResponseHelper::error('That email is already used by another HR officer', 400);
        }
        $updates[] = 'email = ?';
        $params[] = $email ?: null;
    }

    if (isset($input['department'])) {
        $updates[] = 'department = ?';
        $params[] = trim($input['department']);
    }

    if (empty($updates)) {
        ResponseHelper::error('No fields to update', 400);
    }

    $updates[] = 'updated_at = NOW()';
    $params[] = $id;

    $sql = "UPDATE hr_officers SET " . implode(', ', $updates) . " WHERE id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    ResponseHelper::success(null, 'HR officer updated successfully', 200);
}

/**
 * Update HR officer permissions
 */
function handleUpdatePermissions($id, $input)
{
    if (!$id) {
        ResponseHelper::error('HR officer ID is required', 400);
    }

    $db = Database::getInstance()->getConnection();
    $permissions = $input['permissions'] ?? [];

    // Check if officer exists
    $sql = "SELECT id FROM hr_officers WHERE id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        ResponseHelper::notFound('HR officer not found');
    }

    // Update permissions
    foreach ($permissions as $key => $enabled) {
        $sql = "UPDATE hr_permissions SET enabled = ? WHERE hr_officer_id = ? AND permission_key = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$enabled ? 1 : 0, $id, $key]);
    }

    ResponseHelper::success(null, 'Permissions updated successfully', 200);
}

/**
 * Toggle HR officer status
 */
function handleToggleStatus($id, $input)
{
    if (!$id) {
        ResponseHelper::error('HR officer ID is required', 400);
    }

    $db = Database::getInstance()->getConnection();
    $newStatus = $input['status'] ?? null;

    if (!in_array($newStatus, ['Active', 'Inactive'])) {
        ResponseHelper::error('Invalid status', 400);
    }

    $sql = "UPDATE hr_officers SET status = ? WHERE id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$newStatus, $id]);

    ResponseHelper::success(null, "HR officer status changed to $newStatus", 200);
}

/**
 * DELETE requests
 */
function handleDelete($action, $id)
{
    if (!$id) {
        ResponseHelper::error('HR officer ID is required', 400);
    }

    $db = Database::getInstance()->getConnection();

    switch ($action) {
        case 'delete':
            handleDeleteHR($db, $id);
            break;
        
        default:
            ResponseHelper::notFound("Action not found: $action");
    }
}

/**
 * Delete HR officer (soft delete - set to inactive)
 */
function handleDeleteHR($db, $id)
{
    // Check if officer exists
    $sql = "SELECT id FROM hr_officers WHERE id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        ResponseHelper::notFound('HR officer not found');
    }

    // Soft delete by setting status to Inactive
    $sql = "UPDATE hr_officers SET status = 'Inactive' WHERE id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$id]);

    ResponseHelper::success(null, 'HR officer deleted successfully', 200);
}
