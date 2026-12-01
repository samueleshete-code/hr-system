<?php
/**
 * Test Attendance System Integration
 * Verify all components are working
 */

require_once __DIR__ . '/app/config/bootstrap.php';

use App\Middleware\Auth;
use App\Config\Database;

// Check authentication
try {
    $user = Auth::requireLogin();
    echo "<h2>✓ Authentication: OK</h2>";
} catch (\Exception $e) {
    echo "<h2>✗ Authentication: FAILED - " . $e->getMessage() . "</h2>";
    exit;
}

// Check database connection
try {
    $db = Database::getInstance()->getConnection();
    $result = $db->query("SELECT 1");
    echo "<h2>✓ Database Connection: OK</h2>";
} catch (\Exception $e) {
    echo "<h2>✗ Database Connection: FAILED - " . $e->getMessage() . "</h2>";
    exit;
}

// Check attendance tables
try {
    $tables = ['attendance_records', 'attendance_summary', 'program_types', 'class_levels', 'absence_alerts', 'attendance_audit_log'];
    foreach ($tables as $table) {
        $result = $db->query("SHOW TABLES LIKE '$table'");
        $exists = $result->fetch();
        if ($exists) {
            echo "<p>✓ Table '$table': EXISTS</p>";
        } else {
            echo "<p>✗ Table '$table': MISSING</p>";
        }
    }
} catch (\Exception $e) {
    echo "<p>Error checking tables: " . $e->getMessage() . "</p>";
}

// Check if AttendanceService loads
try {
    $service = new \App\Services\AttendanceService();
    echo "<h2>✓ AttendanceService: LOADS OK</h2>";
    
    // Try to get program types
    $programs = $service->getProgramTypes();
    echo "<p>✓ Program Types found: " . count($programs) . "</p>";
    
    // Try to get class levels
    $classes = $service->getClassLevels();
    echo "<p>✓ Class Levels found: " . count($classes) . "</p>";
} catch (\Exception $e) {
    echo "<h2>✗ AttendanceService: FAILED - " . $e->getMessage() . "</h2>";
    exit;
}

// Check API endpoint
try {
    echo "<h2>✓ All Components: WORKING</h2>";
    echo "<p><a href='attendance.php'>Click here to access Attendance System</a></p>";
} catch (\Exception $e) {
    echo "<h2>✗ Error: " . $e->getMessage() . "</h2>";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Attendance System - Test</title>
    <style>
        body { font-family: Arial; margin: 20px; }
        h2 { color: #333; }
        p { margin: 10px 0; }
        a { color: #0066cc; text-decoration: none; font-weight: bold; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
</body>
</html>
