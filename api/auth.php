<?php
/**
 * Wuludebrihan Sunday School Management System
 * Authentication API Endpoints
 * 
 * Handles login, logout, permission checks, and session validation
 */

require_once __DIR__ . '/../app/config/bootstrap.php';

use App\Services\AuthService;
use App\Middleware\Auth;
use App\Middleware\RateLimit;
use App\Middleware\Csrf;
use App\Helpers\ResponseHelper;

header('Content-Type: application/json; charset=utf-8');

// Get request method and action
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'login';

try {
    switch ($method) {
        case 'POST':
            handlePost($action);
            break;
        
        case 'GET':
            handleGet($action);
            break;
        
        case 'DELETE':
            handleDelete($action);
            break;
        
        default:
            ResponseHelper::error('Method not allowed', 405);
    }
} catch (Exception $e) {
    error_log("Auth API Error: " . $e->getMessage());
    ResponseHelper::error('An error occurred', 500);
}

/**
 * Handle POST requests
 */
function handlePost($action)
{
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    
    switch ($action) {
        case 'login':
            handleLogin($input);
            break;
        
        case 'change-password':
            handleChangePassword($input);
            break;
        
        case 'switch-account':
            handleSwitchAccount($input);
            break;
        
        default:
            ResponseHelper::notFound("Action not found: $action");
    }
}

/**
 * Handle GET requests
 */
function handleGet($action)
{
    switch ($action) {
        case 'session':
            handleGetSession();
            break;
        
        case 'permissions':
            handleGetPermissions();
            break;
        
        case 'csrf-token':
            handleGetCsrfToken();
            break;
        
        default:
            ResponseHelper::notFound("Action not found: $action");
    }
}

/**
 * Handle DELETE requests
 */
function handleDelete($action)
{
    switch ($action) {
        case 'logout':
            handleLogout();
            break;
        
        default:
            ResponseHelper::notFound("Action not found: $action");
    }
}

/**
 * Login handler
 */
function handleLogin($input)
{
    // Validate input
    $email = trim($input['email'] ?? $input['username'] ?? '');
    $password = trim($input['password'] ?? '');
    
    if (!$email || !$password) {
        ResponseHelper::validationError([
            'email' => !$email ? 'Username or email is required' : null,
            'password' => !$password ? 'Password is required' : null
        ], 'Username/email and password are required');
    }
    
    // Check rate limiting
    RateLimit::checkLoginRateLimit($email);
    
    $authService = new AuthService();
    
    // Try admin login first, then HR officer, then Visitor
    $user = $authService->loginAdmin($email, $password);
    if (!$user) {
        $user = $authService->loginHR($email, $password);
    }
    if (!$user) {
        $user = $authService->loginVisitor($email, $password);
    }
    
    if (!$user) {
        // Log failed attempt for security
        error_log("Failed login attempt for identifier: $email from IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        ResponseHelper::error('Invalid username/email or password', 401);
    }
    
    // Clear rate limit on successful login
    RateLimit::clearLoginRateLimit($email);
    
    // Login successful
    ResponseHelper::success([
        'user_id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
        'department' => $user['department'] ?? null,
        'phone' => $user['phone'] ?? null
    ], 'Login successful', 200);
}

/**
 * Get current session
 */
function handleGetSession()
{
    // Check if logged in
    $user = Auth::optionalLogin();
    
    if (!$user) {
        ResponseHelper::error('Not logged in', 401);
    }
    
    ResponseHelper::success([
        'user_id' => $user['user_id'],
        'name' => $user['user_name'],
        'role' => $user['user_role'],
        'email' => $_SESSION['user_email'] ?? null,
        'phone' => $_SESSION['user_phone'] ?? null,
        'department' => $_SESSION['user_department'] ?? null,
        'login_time' => $_SESSION['login_time'] ?? null,
        'last_activity' => $_SESSION['last_activity'] ?? null
    ], 'Session active', 200);
}

/**
 * Get user permissions
 */
function handleGetPermissions()
{
    // Require login
    $user = Auth::requireLogin();
    
    if ($user['user_role'] === 'ADMIN') {
        // Admin has all permissions
        $permissions = [
            'members.view' => true,
            'members.create' => true,
            'members.edit' => true,
            'members.archive' => true,
            'members.export' => true,
            'leaves.view' => true,
            'leaves.approve' => true,
            'approvals.view' => true,
            'approvals.approve' => true,
            'reports.view' => true,
            'reports.export' => true,
            'documents.upload' => true,
            'documents.download' => true,
            'settings.view' => true,
            'settings.edit' => true,
            'admin.users' => true,
            'admin.permissions' => true,
            'admin.audit' => true
        ];
    } elseif ($user['user_role'] === 'VISITOR') {
        $permissions = $_SESSION['visitor_permissions'] ?? [
            'attendance.view' => true,
            'attendance.download' => true,
        ];
    } else {
        // HR officer permissions
        $permissions = $_SESSION['permissions'] ?? [];
    }
    
    ResponseHelper::success([
        'permissions' => $permissions,
        'role' => $user['user_role']
    ], 'Permissions retrieved', 200);
}

/**
 * Get CSRF token
 */
function handleGetCsrfToken()
{
    // Require login
    Auth::requireLogin();
    
    // Generate CSRF token if not exists
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
    ResponseHelper::success([
        'csrf_token' => $_SESSION['csrf_token']
    ], 'CSRF token generated', 200);
}

/**
 * Change password handler
 */
function handleChangePassword($input)
{
    // Require login
    $user = Auth::requireLogin();
    
    // Validate input
    $oldPassword = $input['old_password'] ?? '';
    $newPassword = $input['new_password'] ?? '';
    $confirmPassword = $input['confirm_password'] ?? '';
    
    if (!$oldPassword || !$newPassword || !$confirmPassword) {
        ResponseHelper::validationError([
            'old_password' => !$oldPassword ? 'Current password is required' : null,
            'new_password' => !$newPassword ? 'New password is required' : null,
            'confirm_password' => !$confirmPassword ? 'Confirm password is required' : null
        ], 'All password fields are required');
    }
    
    // Validate new password strength
    if (strlen($newPassword) < 12) {
        ResponseHelper::validationError(['new_password' => 'Password must be at least 12 characters'], 'Password too short');
    }
    
    if ($newPassword !== $confirmPassword) {
        ResponseHelper::validationError(['confirm_password' => 'Passwords do not match'], 'Passwords do not match');
    }
    
    if ($newPassword === $oldPassword) {
        ResponseHelper::validationError(['new_password' => 'New password must be different'], 'New password same as old');
    }
    
    // Change password
    $authService = new AuthService();
    $result = $authService->changePassword($user['user_id'], $user['user_role'], $oldPassword, $newPassword);
    
    if (!$result['success']) {
        ResponseHelper::error($result['message'], 400);
    }
    
    ResponseHelper::success(null, 'Password changed successfully', 200);
}

/**
 * Switch active session account (Admin <-> HR Officers)
 */
function handleSwitchAccount($input)
{
    $accountId = trim($input['account_id'] ?? '');
    if (empty($accountId)) {
        ResponseHelper::error('Account ID is required', 400);
        return;
    }

    $db = \App\Config\Database::getInstance()->getConnection();
    if (str_starts_with($accountId, 'ADMIN')) {
        $stmt = $db->prepare("SELECT * FROM admin_accounts WHERE id = ? LIMIT 1");
        $stmt->execute([$accountId]);
        $acc = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$acc) {
            ResponseHelper::notFound('Admin account not found');
            return;
        }
        $_SESSION['user_id'] = $acc['id'];
        $_SESSION['user_role'] = 'ADMIN';
        $_SESSION['user_name'] = $acc['full_name'];
        $_SESSION['user_phone'] = $acc['phone'] ?? '';
        $_SESSION['user_email'] = $acc['email'] ?? '';
    } else {
        $stmt = $db->prepare("SELECT * FROM hr_officers WHERE id = ? AND status = 'Active' LIMIT 1");
        $stmt->execute([$accountId]);
        $acc = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$acc) {
            ResponseHelper::notFound('HR officer not found or inactive');
            return;
        }
        $_SESSION['user_id'] = $acc['id'];
        $_SESSION['user_role'] = 'HR_OFFICER';
        $_SESSION['user_name'] = $acc['full_name'];
        $_SESSION['user_phone'] = $acc['phone'] ?? '';
        $_SESSION['user_email'] = $acc['email'] ?? '';
    }

    ResponseHelper::success([
        'user_id' => $_SESSION['user_id'],
        'user_role' => $_SESSION['user_role'],
        'user_name' => $_SESSION['user_name']
    ], 'Session account switched successfully');
}

/**
 * Logout handler
 */
function handleLogout()
{
    // Require login to logout
    $user = Auth::requireLogin();
    
    // Perform logout
    $authService = new AuthService();
    $authService->logout();
    
    ResponseHelper::success(null, 'Logged out successfully', 200);
}
