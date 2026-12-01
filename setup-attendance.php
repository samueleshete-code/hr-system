<?php
/**
 * Wuludebrihan Sunday School - Attendance System Setup Script
 * One-click installation and verification
 * 
 * Access: http://localhost/wuludebirhan/setup-attendance.php
 */

session_start();
require_once __DIR__ . '/config.php';

// Restrict to development environment or admin user
$isDev = APP_ENV === 'development';
$isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'ADMIN';

if (!$isDev && !$isAdmin) {
    die('<h2>⛔ Unauthorized Access</h2><p>This setup script can only be accessed in development mode or by administrators.</p>');
}

$db = getDBConnection();
$results = [];
$errors = [];

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance System Setup | Wuludebrihan</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #8B6F47; margin-bottom: 10px; border-bottom: 3px solid #8B6F47; padding-bottom: 10px; }
        .subtitle { color: #666; margin-bottom: 30px; }
        .step { margin: 25px 0; padding: 15px; background: #f9f9f9; border-left: 4px solid #8B6F47; border-radius: 4px; }
        .step h3 { color: #8B6F47; margin-bottom: 10px; }
        .status { display: inline-block; padding: 5px 10px; border-radius: 3px; font-weight: bold; margin-left: 10px; }
        .status.success { background: #d4edda; color: #155724; }
        .status.error { background: #f8d7da; color: #721c24; }
        .status.warning { background: #fff3cd; color: #856404; }
        .status.info { background: #d1ecf1; color: #0c5460; }
        .code { background: #f4f4f4; padding: 10px; border-radius: 3px; font-family: monospace; overflow-x: auto; margin: 10px 0; }
        button { background: #8B6F47; color: white; border: none; padding: 12px 24px; border-radius: 4px; cursor: pointer; font-size: 16px; }
        button:hover { background: #6d5635; }
        .button-group { margin-top: 20px; display: flex; gap: 10px; }
        .alert { padding: 15px; border-radius: 4px; margin: 20px 0; }
        .alert-success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; }
        .alert-error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; }
        .alert-warning { background: #fff3cd; border: 1px solid #ffeaa7; color: #856404; }
        .alert-info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f4f4f4; font-weight: bold; }
        tr:hover { background: #f9f9f9; }
        .success-check { color: #28a745; font-weight: bold; }
        .error-cross { color: #dc3545; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <h1>✝ Attendance System Setup</h1>
        <p class="subtitle">Wuludebrihan Sunday School - Database & Module Installation</p>

        <?php
        // Step 1: Check Database Connection
        ?>
        <div class="step">
            <h3>
                Step 1: Database Connection
                <?php
                try {
                    $db->query("SELECT 1");
                    echo '<span class="status success">✓ Connected</span>';
                    $results['db_connection'] = true;
                } catch (Exception $e) {
                    echo '<span class="status error">✗ Failed</span>';
                    $errors[] = 'Database connection failed: ' . $e->getMessage();
                    $results['db_connection'] = false;
                }
                ?>
            </h3>
            <p>Verifying MySQL connection...</p>
        </div>

        <?php
        // Step 2: Check Existing Tables
        ?>
        <div class="step">
            <h3>
                Step 2: Verify Existing Tables
                <?php
                $tableExists = false;
                try {
                    $result = $db->query("SHOW TABLES LIKE 'members'");
                    $table = $result->fetch();
                    if ($table) {
                        echo '<span class="status success">✓ Members table found</span>';
                        $results['members_table'] = true;
                    } else {
                        echo '<span class="status error">✗ Members table not found</span>';
                        $errors[] = 'Members table not found in database';
                        $results['members_table'] = false;
                    }
                } catch (Exception $e) {
                    echo '<span class="status error">✗ Error</span>';
                    $errors[] = 'Error checking members table: ' . $e->getMessage();
                    $results['members_table'] = false;
                }
                ?>
            </h3>
            <p>Looking for existing members table...</p>
        </div>

        <?php
        // Step 3: Create Attendance Tables
        ?>
        <div class="step">
            <h3>Step 3: Create Attendance Tables</h3>
            <p>Installing required database schema...</p>
            <?php
            
            if ($results['db_connection'] && $results['members_table']) {
                $tables_to_create = [
                    'attendance_records' => 'Main attendance records',
                    'attendance_summary' => 'Cached attendance statistics',
                    'program_types' => 'Program type master data',
                    'class_levels' => 'Class level master data',
                    'absence_alerts' => 'Consecutive absence alerts',
                    'attendance_audit_log' => 'Audit trail'
                ];

                echo '<table>';
                echo '<thead><tr><th>Table</th><th>Status</th><th>Description</th></tr></thead><tbody>';

                foreach ($tables_to_create as $table => $desc) {
                    $tableStatusOk = false;
                    try {
                        $result = $db->query("SHOW TABLES LIKE '$table'");
                        $exists = $result->fetch();
                        
                        if (!$exists && $_POST['action'] === 'install') {
                            // Load and execute migration SQL
                            $migration_file = __DIR__ . '/database/migrations/create_attendance_tables.sql';
                            
                            if (file_exists($migration_file)) {
                                $sql = file_get_contents($migration_file);
                                // Split by semicolon and execute each statement
                                $statements = array_filter(array_map('trim', explode(';', $sql)));
                                
                                foreach ($statements as $stmt) {
                                    if (!empty($stmt)) {
                                        $db->query($stmt);
                                    }
                                }
                                
                                $results['tables_created'] = true;
                                $tableStatusOk = true;
                                echo "<tr><td>$table</td><td><span class='success-check'>✓</span></td><td>$desc</td></tr>";
                            }
                        } elseif ($exists) {
                            $tableStatusOk = true;
                            echo "<tr><td>$table</td><td><span class='success-check'>✓ Exists</span></td><td>$desc</td></tr>";
                        } else {
                            echo "<tr><td>$table</td><td><span class='status info'>⟳ Pending</span></td><td>$desc</td></tr>";
                        }
                    } catch (Exception $e) {
                        echo "<tr><td>$table</td><td><span class='error-cross'>✗</span></td><td>Error: {$e->getMessage()}</td></tr>";
                        $errors[] = "Error creating $table: " . $e->getMessage();
                    }
                }
                
                echo '</tbody></table>';
            }
            ?>
        </div>

        <?php
        // Step 4: Verify File Structure
        ?>
        <div class="step">
            <h3>Step 4: Verify File Structure</h3>
            <p>Checking required files...</p>
            <?php
            $required_files = [
                'attendance.php' => 'Main UI interface',
                'api/attendance.php' => 'API router',
                'app/services/AttendanceService.php' => 'Business logic',
                'app/controllers/AttendanceController.php' => 'API controller',
                'database/migrations/create_attendance_tables.sql' => 'Database schema'
            ];

            echo '<table>';
            echo '<thead><tr><th>File</th><th>Status</th><th>Description</th></tr></thead><tbody>';

            foreach ($required_files as $file => $desc) {
                $path = __DIR__ . '/' . $file;
                if (file_exists($path)) {
                    $size = filesize($path);
                    echo "<tr><td>$file</td><td><span class='success-check'>✓ Found</span></td><td>$desc ({$size} bytes)</td></tr>";
                    $results["file_$file"] = true;
                } else {
                    echo "<tr><td>$file</td><td><span class='error-cross'>✗ Missing</span></td><td>$desc</td></tr>";
                    $errors[] = "Missing file: $file";
                    $results["file_$file"] = false;
                }
            }

            echo '</tbody></table>';
            ?>
        </div>

        <?php
        // Step 5: Verification
        ?>
        <div class="step">
            <h3>Step 5: System Verification</h3>
            <?php
            
            $allPassed = true;
            foreach ($results as $key => $value) {
                if ($value === false) {
                    $allPassed = false;
                    break;
                }
            }

            if ($allPassed && empty($errors)) {
                echo '<div class="alert alert-success">
                    <strong>✓ Installation Complete!</strong><br>
                    All components are installed and verified. The Attendance System is ready to use.
                </div>';

                echo '<div class="button-group">
                    <button onclick="window.location.href=\'attendance.php\'">📅 Go to Attendance System</button>
                    <button onclick="window.location.href=\'dashboard.php\'" style="background: #6c757d;">← Back to Dashboard</button>
                </div>';
            } else {
                echo '<div class="alert alert-warning">
                    <strong>⚠ Setup Incomplete</strong><br>
                    Please complete the following:
                </div>';
                
                if (!$results['db_connection']) {
                    echo '<div class="alert alert-error">
                        <strong>Database Connection Failed</strong><br>
                        Cannot connect to MySQL. Check config.php credentials.
                    </div>';
                } else {
                    echo '<div class="button-group">
                        <form method="POST">
                            <input type="hidden" name="action" value="install">
                            <button type="submit">🔧 Install Tables Now</button>
                        </form>
                    </div>';
                }
            }

            if (!empty($errors)) {
                echo '<div class="alert alert-error"><strong>Errors:</strong><ul>';
                foreach ($errors as $error) {
                    echo "<li>$error</li>";
                }
                echo '</ul></div>';
            }
            ?>
        </div>

        <!-- Summary -->
        <div class="step" style="background: #e7f3ff; border-left-color: #17a2b8;">
            <h3>📋 Summary</h3>
            <table>
                <tr>
                    <td><strong>Database Connection:</strong></td>
                    <td><?php echo $results['db_connection'] ? '✓ OK' : '✗ Failed'; ?></td>
                </tr>
                <tr>
                    <td><strong>Members Table:</strong></td>
                    <td><?php echo $results['members_table'] ? '✓ Found' : '✗ Not found'; ?></td>
                </tr>
                <tr>
                    <td><strong>Attendance Tables:</strong></td>
                    <td><?php echo isset($results['tables_created']) && $results['tables_created'] ? '✓ Created' : '⟳ Pending'; ?></td>
                </tr>
                <tr>
                    <td><strong>Required Files:</strong></td>
                    <td><?php 
                        $filesOk = true;
                        foreach ($results as $k => $v) {
                            if (strpos($k, 'file_') === 0 && $v === false) {
                                $filesOk = false;
                            }
                        }
                        echo $filesOk ? '✓ All present' : '✗ Some missing';
                    ?></td>
                </tr>
            </table>
        </div>

        <!-- Next Steps -->
        <div class="step" style="background: #f0f9ff; border-left-color: #28a745;">
            <h3>🚀 Next Steps</h3>
            <ol>
                <li><strong>Access the System:</strong> Navigate to <code style="background: #f4f4f4; padding: 2px 6px;">http://localhost/wuludebirhan/attendance.php</code></li>
                <li><strong>Mark Attendance:</strong> Go to "Daily Attendance" and mark the first session</li>
                <li><strong>View Reports:</strong> Check "Engagement Report" to see member statistics</li>
                <li><strong>Monitor Alerts:</strong> Review "Absence Alerts" for follow-ups</li>
                <li><strong>Read Documentation:</strong> See <code style="background: #f4f4f4; padding: 2px 6px;">ATTENDANCE_SETUP.md</code> for full details</li>
            </ol>
        </div>

        <!-- Documentation Links -->
        <div class="step" style="background: #f5f5f5;">
            <h3>📚 Documentation</h3>
            <ul>
                <li><a href="ATTENDANCE_QUICKSTART.md" target="_blank">Quick Start Guide (5-min setup)</a></li>
                <li><a href="ATTENDANCE_SETUP.md" target="_blank">Complete Setup Guide</a></li>
                <li><a href="attendance.php">Go to Attendance System</a></li>
            </ul>
        </div>

        <hr style="margin: 30px 0; border: none; border-top: 1px solid #ddd;">
        <p style="text-align: center; color: #666; font-size: 12px;">
            Wuludebrihan Sunday School Management System v1.0.0 | 
            Setup Script Version 1.0 | 
            <?php echo date('Y-m-d H:i:s'); ?>
        </p>
    </div>
</body>
</html>
