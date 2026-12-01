<?php
/**
 * Wuludebrihan Sunday School Management System - REST API Router
 * HANDLES ALL FRONTEND REQUESTS
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/config.php';

// ============================================================================
// ROUTE HANDLING
// ============================================================================
$method = $_SERVER['REQUEST_METHOD'];

// Use PATH_INFO which Apache provides automatically (more reliable)
if (!empty($_SERVER['PATH_INFO'])) {
    $path = $_SERVER['PATH_INFO'];
} else {
    // Fallback: parse REQUEST_URI
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $path = str_replace('%20', ' ', $path);
    $path = str_replace('Hr Managment System/wuludebrihan-app/backend/', '', $path);
    $path = str_replace('wuludebrihan-app/backend/', '', $path);
}

$path = trim($path, '/');
$path = str_replace('api.php', '', $path);
$path = trim($path, '/');

$parts = explode('/', $path);
$resource = trim($parts[0] ?? '');
$action = trim($parts[1] ?? '');
$id = trim($parts[2] ?? '');

// ============================================================================
// API ENDPOINTS ROUTER
// ============================================================================

// AUTHENTICATION
if ($resource === 'auth') {
    require_once __DIR__ . '/endpoints/auth.php';
    handleAuth($method, $action, $id);
}
// MEMBERS MANAGEMENT
elseif ($resource === 'members') {
    require_once __DIR__ . '/endpoints/members.php';
    handleMembers($method, $action, $id);
}
// REPORTS & EXPORT
elseif ($resource === 'reports') {
    require_once __DIR__ . '/endpoints/reports.php';
    handleReports($method, $action, $id);
}
// APPROVALS
elseif ($resource === 'approvals') {
    require_once __DIR__ . '/endpoints/approvals.php';
    handleApprovals($method, $action, $id);
}
// LEAVE REQUESTS
elseif ($resource === 'leaves') {
    require_once __DIR__ . '/endpoints/leaves.php';
    handleLeaves($method, $action, $id);
}
// FORM FIELDS
elseif ($resource === 'form-fields') {
    require_once __DIR__ . '/endpoints/form-fields.php';
    handleFormFields($method, $action, $id);
}
// SYSTEM SETTINGS
elseif ($resource === 'settings') {
    require_once __DIR__ . '/endpoints/settings.php';
    handleSettings($method, $action, $id);
}
// HR STAFF MANAGEMENT
elseif ($resource === 'hr-staff') {
    require_once __DIR__ . '/endpoints/hr-staff.php';
    handleHrStaff($method, $action, $id);
}
// FILE UPLOAD/DOWNLOAD
elseif ($resource === 'files') {
    require_once __DIR__ . '/endpoints/files.php';
    handleFiles($method, $action, $id);
}
// AUDIT LOGS
elseif ($resource === 'audit') {
    require_once __DIR__ . '/endpoints/audit.php';
    handleAudit($method, $action, $id);
}
// DASHBOARD DATA
elseif ($resource === 'dashboard') {
    require_once __DIR__ . '/endpoints/dashboard.php';
    handleDashboard($method, $action, $id);
}
else {
    // Debug: log what we received
    error_log("Route not found - Resource: '$resource', Action: '$action', ID: '$id'");
    error_log("Full path: '$path'");
    sendError('Route not found. Resource: ' . $resource, 404);
}
