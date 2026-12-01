<?php
/**
 * Wuludebrihan Sunday School Management System - Configuration
 * DATABASE & API Settings
 */

// ============================================================================
// DATABASE CONFIGURATION
// ============================================================================
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'wuludebrihan_db');
define('DB_PORT', getenv('DB_PORT') ?: 3306);

// ============================================================================
// APPLICATION SETTINGS
// ============================================================================
define('APP_NAME', 'Wuludebrihan Sunday School MS');
define('APP_VERSION', '1.0.0');
define('APP_ENV', getenv('APP_ENV') ?: 'development');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_UPLOAD_SIZE', 50 * 1024 * 1024); // 50 MB

// ============================================================================
// SECURITY SETTINGS
// ============================================================================
define('JWT_SECRET', getenv('JWT_SECRET') ?: 'your-super-secret-jwt-key-change-in-production');
define('JWT_EXPIRY', 86400 * 7); // 7 days
define('CORS_ORIGIN', getenv('CORS_ORIGIN') ?: '*');

// ============================================================================
// SESSION CONFIGURATION
// ============================================================================
ini_set('session.use_strict_mode', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Strict');
session_start();

// ============================================================================
// ERROR HANDLING & LOGGING
// ============================================================================
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// ============================================================================
// DATABASE CONNECTION
// ============================================================================
function getDBConnection() {
    static $conn = null;
    
    if ($conn === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $conn = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['error' => 'Database connection failed', 'message' => APP_ENV === 'development' ? $e->getMessage() : '']));
        }
    }
    
    return $conn;
}

// ============================================================================
// RESPONSE HELPER FUNCTIONS
// ============================================================================
function sendJSON($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: ' . CORS_ORIGIN);
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    echo json_encode($data);
    exit;
}

function sendSuccess($data = [], $message = 'Success', $statusCode = 200) {
    sendJSON([
        'success' => true,
        'message' => $message,
        'data' => $data
    ], $statusCode);
}

function sendError($message = 'Error', $statusCode = 400, $details = []) {
    sendJSON([
        'success' => false,
        'message' => $message,
        'details' => $details
    ], $statusCode);
}

// ============================================================================
// AUTHENTICATION HELPERS
// ============================================================================
function getCurrentUser() {
    return $_SESSION['user'] ?? null;
}

function getCurrentRole() {
    return $_SESSION['role'] ?? null;
}

function isAdmin() {
    return getCurrentRole() === 'ADMIN';
}

function requireAuth() {
    if (!getCurrentUser()) {
        sendError('Unauthorized: Please log in', 401);
    }
}

function requireAdmin() {
    requireAuth();
    if (!isAdmin()) {
        sendError('Forbidden: Administrator access required', 403);
    }
}

// ============================================================================
// LOGGING FUNCTION (Audit Trail)
// ============================================================================
function logAudit($actionType, $details, $ipAddress = null) {
    try {
        if ($ipAddress === null) {
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        }
        
        $actor = getCurrentUser() ?? 'System';
        $ethDate = gregorianToEthiopic(date('Y'), date('m'), date('d'));
        $timestamp_ec = $ethDate['monthAm'] . ' ' . $ethDate['day'] . ' ቀን ' . $ethDate['year'] . ' ዓ.ም | ' . date('H:i');
        
        $db = getDBConnection();
        $db->prepare("
            INSERT INTO audit_logs (timestamp_ec, actor_name, action_type, action_details, ip_address)
            VALUES (?, ?, ?, ?, ?)
        ")->execute([
            $timestamp_ec,
            $actor,
            $actionType,
            $details,
            $ipAddress
        ]);
    } catch (Exception $e) {
        error_log('Audit logging failed: ' . $e->getMessage());
    }
}

// ============================================================================
// ETHIOPIAN CALENDAR CONVERSION
// ============================================================================
function gregorianToEthiopic($year, $month, $day) {
    $monthsAm = ["መስከረም", "ጥቅምት", "ኅዳር", "ታኅሣሥ", "ጥር", "የካቲት", 
                 "መጋቢት", "ሚያዝያ", "ግንቦት", "ሰኞ", "ሐምሌ", "ነሐሴ", "ጳጉሜ"];
    $monthsEn = ["Meskerem", "Tikimt", "Hidar", "Tahsas", "Tir", "Yekatit",
                 "Megabit", "Miazia", "Ginbot", "Sene", "Hamle", "Nehase", "Pagume"];
    
    $jdn = floor((14 - $month) / 12);
    $jyear = $year + 4800 - $jdn;
    $jmonth = $month + 12 * $jdn - 3;
    $jdn = $day + floor((153 * $jmonth + 2) / 5) + 365 * $jyear + floor($jyear / 4) - 
           floor($jyear / 100) + floor($jyear / 400) - 32045;
    
    $r = ($jdn - 1723856) % 1461;
    $n = ($r % 365) + 365 * floor($r / 1460);
    $ethYear = 4 * floor(($jdn - 1723856) / 1461) + floor($r / 365) - floor($r / 1460);
    $ethMonth = floor($n / 30) + 1;
    $ethDay = ($n % 30) + 1;
    
    return [
        'year' => $ethYear,
        'month' => $ethMonth,
        'day' => $ethDay,
        'monthAm' => $monthsAm[$ethMonth - 1] ?? 'Unknown',
        'monthEn' => $monthsEn[$ethMonth - 1] ?? 'Unknown'
    ];
}

// ============================================================================
// UTILITY FUNCTIONS
// ============================================================================
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function generateID($prefix = 'WB-') {
    return $prefix . strtoupper(bin2hex(random_bytes(8)));
}

function generateSequentialID($prefix, $lastID) {
    $num = intval(substr($lastID, strlen($prefix))) + 1;
    return $prefix . str_pad($num, 6, '0', STR_PAD_LEFT);
}
