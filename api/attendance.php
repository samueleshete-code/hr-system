<?php
/**
 * Wuludebrihan Sunday School - Attendance API Router
 * Routes attendance system API requests to the appropriate controller
 */

require_once __DIR__ . '/../app/config/bootstrap.php';
require_once __DIR__ . '/../app/controllers/AttendanceController.php';

use App\Middleware\Auth;
use App\Controllers\AttendanceController;
use App\Helpers\ResponseHelper;

if (!function_exists('sendSuccess')) {
    function sendSuccess($data = null, $message = 'Success', $code = 200) {
        return ResponseHelper::success($data, $message, $code);
    }
}

if (!function_exists('sendError')) {
    function sendError($message = 'Error', $code = 400, $errors = null) {
        return ResponseHelper::error($message, $code, $errors);
    }
}

if (!function_exists('sanitizeInput')) {
    function sanitizeInput($data) {
        if (is_array($data)) {
            return array_map('sanitizeInput', $data);
        }
        return is_string($data) ? htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8') : $data;
    }
}

// Set response headers
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Require authentication
try {
    $user = Auth::requireLogin();
} catch (\Exception $e) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Initialize controller
$controller = new AttendanceController();

// Parse action from query parameter or URL path
$action = $_GET['action'] ?? null;
$segments = [];

if (empty($action)) {
    $request = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $request = preg_replace('#^.*?api/attendance(\.php)?/?#i', '', $request);
    $request = trim($request, '/');
    if ($request !== '') {
        $segments = explode('/', $request);
        $action = array_shift($segments);
    }
}

// Route requests
try {
    if (empty($action)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid endpoint']);
        exit;
    }

    // Strict Visitor Access Enforcement: read & export only (never set/modify/delete attendance)
    if (($user['user_role'] ?? '') === 'VISITOR') {
        $visPerms = $_SESSION['visitor_permissions'] ?? ['attendance.view' => false, 'attendance.download' => false];
        $canView  = !empty($visPerms['attendance.view']);
        $canDl    = !empty($visPerms['attendance.download']);

        $blockedForVisitor = in_array($action, ['mark', 'bulk', 'record'], true)
            || ($action === 'alerts' && $_SERVER['REQUEST_METHOD'] !== 'GET')
            || $_SERVER['REQUEST_METHOD'] !== 'GET';

        if ($blockedForVisitor) {
            http_response_code(403);
            sendError('Visitors are not permitted to mark, modify, or delete attendance records.', 403);
            exit;
        }
        if ($action === 'export') {
            if (!$canDl) {
                http_response_code(403);
                sendError('Report downloading is disabled for your Visitor account.', 403);
                exit;
            }
            try {
                (new \App\Services\AuthService())->logAudit(
                    'VISITOR_DOWNLOAD_REPORT',
                    $user['user_id'],
                    'VISITOR',
                    'Visitor exported attendance report via API',
                    $_SERVER['REMOTE_ADDR'] ?? 'unknown'
                );
            } catch (\Exception $ex) {}
        } elseif (!$canView) {
            http_response_code(403);
            sendError('Attendance viewing is disabled for your Visitor account.', 403);
            exit;
        }
    }

    switch ($action) {
        // Marking attendance
        case 'mark':
            $controller->markAttendance();
            break;

        case 'bulk':
            $controller->markBulkAttendance();
            break;

        // Records
        case 'records':
            $controller->getRecords();
            break;

        // Member history
        case 'member':
            $_GET['member_id'] = $segments[0] ?? $_GET['member_id'] ?? null;
            $controller->getMemberHistory();
            break;

        // Engagement report
        case 'engagement':
            $controller->getEngagementReport();
            break;

        // Alerts
        case 'alerts':
            if ($_SERVER['REQUEST_METHOD'] === 'GET') {
                $controller->getAlerts();
            } elseif ($segments[0] === 'resolve' || (count($segments) > 0 && $segments[1] === 'resolve')) {
                $_GET['alert_id'] = $segments[0] ?? $_GET['alert_id'] ?? null;
                $controller->resolveAlert();
            }
            break;

        // Dashboard
        case 'dashboard':
            $controller->getDashboard();
            break;

        // Program types
        case 'program-types':
            $controller->getProgramTypes();
            break;

        // Class levels
        case 'class-levels':
            $controller->getClassLevels();
            break;

        // Departments
        case 'departments':
            $controller->getDepartments();
            break;

        // Search members
        case 'members':
            if ($segments[0] === 'search') {
                $controller->searchMembers();
            } else {
                http_response_code(404);
                sendError('Not found', 404);
            }
            break;

        // Delete record
        case 'record':
            $_GET['record_id'] = $segments[0] ?? $_GET['record_id'] ?? null;
            $controller->deleteRecord();
            break;

        // Export
        case 'export':
            $controller->exportData();
            break;

        default:
            http_response_code(404);
            sendError('Endpoint not found', 404);
    }

} catch (\Exception $e) {
    error_log('Attendance API Error: ' . $e->getMessage());
    http_response_code(500);
    sendError('Server error: ' . $e->getMessage(), 500);
}
