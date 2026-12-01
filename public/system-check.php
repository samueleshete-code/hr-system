<?php
/**
 * Wuludebrihan System Health Check
 * Verifies PHP version, database connection, and file permissions
 */

// Bootstrap handles session start (and ini_set before start).
// Do NOT call session_start() here — bootstrap does it correctly.
require_once dirname(__DIR__) . '/app/config/bootstrap.php';

$checks  = [];
$errors  = [];
$warnings = [];

// ============================================================================
// 1. PHP Version Check
// ============================================================================
$phpVersion = phpversion();
$checks['php_version'] = [
    'name' => 'PHP Version',
    'required' => '8.2+',
    'current' => $phpVersion,
    'status' => version_compare($phpVersion, '8.2.0', '>=') ? 'PASS' : 'FAIL'
];

if ($checks['php_version']['status'] === 'FAIL') {
    $errors[] = "PHP version must be 8.2 or higher (current: $phpVersion)";
}

// ============================================================================
// 2. Required Extensions Check
// ============================================================================
$requiredExtensions = ['pdo', 'pdo_mysql', 'mbstring', 'json', 'fileinfo'];
$checks['extensions'] = [];

foreach ($requiredExtensions as $ext) {
    $loaded = extension_loaded($ext);
    $checks['extensions'][$ext] = [
        'name' => ucfirst($ext),
        'status' => $loaded ? 'PASS' : 'FAIL'
    ];
    
    if (!$loaded) {
        $errors[] = "PHP extension '$ext' is not loaded";
    }
}

// ============================================================================
// 3. Environment File Check
// ============================================================================
$envFile = dirname(__DIR__) . '/.env';
$checks['env_file'] = [
    'name' => '.env File',
    'path' => $envFile,
    'exists' => file_exists($envFile) ? 'YES' : 'NO',
    'readable' => file_exists($envFile) && is_readable($envFile) ? 'YES' : 'NO',
    'status' => file_exists($envFile) ? 'PASS' : 'FAIL'
];

if (!file_exists($envFile)) {
    $errors[] = ".env file not found. Copy .env.example to .env";
}

// ============================================================================
// 4. Directory Permissions Check
// ============================================================================
$directories = [
    'storage/logs' => dirname(__DIR__) . '/storage/logs',
    'storage/private/uploads' => dirname(__DIR__) . '/storage/private/uploads'
];

$checks['directories'] = [];

foreach ($directories as $name => $path) {
    $exists = is_dir($path);
    $writable = is_writable($path);
    
    $checks['directories'][$name] = [
        'path' => $path,
        'exists' => $exists ? 'YES' : 'NO',
        'writable' => $writable ? 'YES' : 'NO',
        'status' => ($exists && $writable) ? 'PASS' : 'FAIL'
    ];
    
    if (!$exists || !$writable) {
        $errors[] = "Directory '$name' must exist and be writable: $path";
    }
}

// ============================================================================
// 5. Database Connection Check
// ============================================================================
$dbCheck = ['name' => 'Database Connection', 'status' => 'FAIL', 'message' => 'Not tested'];

try {
    // Bootstrap already loaded at top of this file — just get the connection
    $db = \App\Config\Database::getInstance()->getConnection();
    $stmt = $db->query("SELECT 1 as test");
    $result = $stmt->fetch();

    if ($result && $result['test'] == 1) {
        $dbCheck['status']  = 'PASS';
        $dbCheck['message'] = 'Connected to ' . getenv('DB_NAME') . ' on ' . getenv('DB_HOST');
    } else {
        $dbCheck['status']  = 'FAIL';
        $dbCheck['message'] = 'Connection test query failed';
        $errors[] = $dbCheck['message'];
    }

} catch (Exception $e) {
    $dbCheck['status'] = 'FAIL';
    $dbCheck['message'] = $e->getMessage();
    $errors[] = "Database Error: " . $e->getMessage();
}

$checks['database'] = $dbCheck;

// ============================================================================
// 6. Database Tables Check
// ============================================================================
$dbTablesCheck = ['name' => 'Database Tables', 'status' => 'FAIL', 'tables' => []];

if ($checks['database']['status'] === 'PASS') {
    try {
        $requiredTables = [
            'admin_accounts',
            'hr_officers',
            'hr_permissions',
            'members',
            'form_fields',
            'member_custom_field_values',
            'service_history',
            'member_documents',
            'member_id_cards',
            'leave_requests',
            'sensitive_change_requests',
            'attendance_sessions',
            'attendance_records',
            'notifications',
            'system_settings',
            'audit_logs'
        ];
        
        $stmt = $db->query("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ?", [getenv('DB_NAME')]);
        $existingTables = array_map(fn($row) => $row['TABLE_NAME'], $stmt->fetchAll());
        
        $missingTables = array_diff($requiredTables, $existingTables);
        
        foreach ($requiredTables as $table) {
            $dbTablesCheck['tables'][$table] = in_array($table, $existingTables) ? 'EXISTS' : 'MISSING';
        }
        
        if (empty($missingTables)) {
            $dbTablesCheck['status'] = 'PASS';
        } else {
            $dbTablesCheck['status'] = 'FAIL';
            $errors[] = "Missing database tables: " . implode(', ', $missingTables);
        }
        
    } catch (Exception $e) {
        $dbTablesCheck['status'] = 'FAIL';
        $dbTablesCheck['message'] = $e->getMessage();
        $errors[] = "Error checking tables: " . $e->getMessage();
    }
}

$checks['db_tables'] = $dbTablesCheck;

// ============================================================================
// 7. Admin Account Check
// ============================================================================
$adminCheck = ['name' => 'Admin Account', 'status' => 'UNKNOWN', 'exists' => false];

if ($checks['database']['status'] === 'PASS') {
    try {
        $stmt = $db->query("SELECT COUNT(*) as count FROM admin_accounts");
        $result = $stmt->fetch();
        $adminExists = $result['count'] > 0;
        
        $adminCheck['exists'] = $adminExists;
        if ($adminExists) {
            $adminCheck['status'] = 'PASS';
            $adminCheck['message'] = 'Admin account exists';
        } else {
            $adminCheck['status'] = 'WARNING';
            $adminCheck['message'] = 'No admin account found - run setup.php';
            $warnings[] = "No administrator account found. Please visit setup.php to create one.";
        }
        
    } catch (Exception $e) {
        $adminCheck['status'] = 'FAIL';
        $adminCheck['message'] = $e->getMessage();
    }
}

$checks['admin_account'] = $adminCheck;

// ============================================================================
// Calculate Overall Status
// ============================================================================
$overallStatus = 'PASS';
if (!empty($errors)) {
    $overallStatus = 'FAIL';
} elseif (!empty($warnings)) {
    $overallStatus = 'WARNING';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Health Check - Wuludebrihan</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #1a5490 0%, #0d3a66 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .header p {
            font-size: 16px;
            opacity: 0.9;
        }
        
        .status-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            margin: 10px 0;
            font-size: 14px;
        }
        
        .status-pass {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .status-fail {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .status-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }
        
        .content {
            padding: 30px;
        }
        
        .check-section {
            margin-bottom: 30px;
        }
        
        .check-section h2 {
            font-size: 18px;
            color: #333;
            margin-bottom: 15px;
            border-bottom: 2px solid #1a5490;
            padding-bottom: 10px;
        }
        
        .check-item {
            background: #f9f9f9;
            border-left: 4px solid #ddd;
            padding: 12px 15px;
            margin-bottom: 10px;
            border-radius: 4px;
        }
        
        .check-item.pass {
            border-left-color: #28a745;
            background: #f0f8f5;
        }
        
        .check-item.fail {
            border-left-color: #dc3545;
            background: #fef5f5;
        }
        
        .check-item.warning {
            border-left-color: #ffc107;
            background: #fffbf0;
        }
        
        .check-label {
            font-weight: 600;
            color: #333;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .check-value {
            color: #666;
            font-size: 13px;
            margin-top: 5px;
            font-family: monospace;
        }
        
        .icon {
            display: inline-block;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            text-align: center;
            line-height: 20px;
            font-weight: bold;
            color: white;
            font-size: 12px;
        }
        
        .icon.pass {
            background: #28a745;
        }
        
        .icon.fail {
            background: #dc3545;
        }
        
        .icon.warning {
            background: #ffc107;
            color: #333;
        }
        
        .errors, .warnings {
            margin-top: 30px;
            padding: 20px;
            border-radius: 8px;
        }
        
        .errors {
            background: #fef5f5;
            border: 1px solid #f5c6cb;
        }
        
        .errors h3 {
            color: #721c24;
            margin-bottom: 10px;
        }
        
        .errors li {
            color: #721c24;
            margin-left: 20px;
            margin-bottom: 8px;
        }
        
        .warnings {
            background: #fffbf0;
            border: 1px solid #ffeeba;
        }
        
        .warnings h3 {
            color: #856404;
            margin-bottom: 10px;
        }
        
        .warnings li {
            color: #856404;
            margin-left: 20px;
            margin-bottom: 8px;
        }
        
        .next-steps {
            background: #e7f3ff;
            border-left: 4px solid #1a5490;
            padding: 20px;
            margin-top: 30px;
            border-radius: 4px;
        }
        
        .next-steps h3 {
            color: #1a5490;
            margin-bottom: 10px;
        }
        
        .next-steps ol {
            margin-left: 20px;
            color: #333;
        }
        
        .next-steps li {
            margin-bottom: 8px;
        }
        
        .next-steps a {
            color: #1a5490;
            text-decoration: none;
            font-weight: 600;
        }
        
        .next-steps a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>ውሉደ ብርሃን - System Health Check</h1>
            <p>Wuludebrihan Sunday School Management System</p>
            <div class="status-badge status-<?php echo strtolower($overallStatus); ?>">
                <?php echo $overallStatus; ?>
            </div>
        </div>
        
        <div class="content">
            <!-- PHP Version -->
            <div class="check-section">
                <h2>Environment</h2>
                
                <div class="check-item <?php echo strtolower($checks['php_version']['status']); ?>">
                    <div class="check-label">
                        <span>
                            <span class="icon <?php echo strtolower($checks['php_version']['status']); ?>">
                                <?php echo $checks['php_version']['status'] === 'PASS' ? '✓' : '✗'; ?>
                            </span>
                            PHP Version
                        </span>
                        <span><?php echo $checks['php_version']['current']; ?></span>
                    </div>
                    <div class="check-value">Required: <?php echo $checks['php_version']['required']; ?></div>
                </div>
                
                <!-- Extensions -->
                <div class="check-item">
                    <div class="check-label">PHP Extensions</div>
                    <?php foreach ($checks['extensions'] as $ext => $check): ?>
                        <div class="check-value">
                            <span class="icon <?php echo strtolower($check['status']); ?>">
                                <?php echo $check['status'] === 'PASS' ? '✓' : '✗'; ?>
                            </span>
                            <?php echo $check['name']; ?> - <?php echo $check['status']; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- .env File -->
                <div class="check-item <?php echo strtolower($checks['env_file']['status']); ?>">
                    <div class="check-label">
                        <span>
                            <span class="icon <?php echo strtolower($checks['env_file']['status']); ?>">
                                <?php echo $checks['env_file']['status'] === 'PASS' ? '✓' : '✗'; ?>
                            </span>
                            .env Configuration File
                        </span>
                    </div>
                    <div class="check-value">
                        Path: <?php echo $checks['env_file']['path']; ?><br>
                        Exists: <?php echo $checks['env_file']['exists']; ?> | Readable: <?php echo $checks['env_file']['readable']; ?>
                    </div>
                </div>
            </div>
            
            <!-- Directories -->
            <div class="check-section">
                <h2>File System</h2>
                <?php foreach ($checks['directories'] as $name => $check): ?>
                    <div class="check-item <?php echo strtolower($check['status']); ?>">
                        <div class="check-label">
                            <span>
                                <span class="icon <?php echo strtolower($check['status']); ?>">
                                    <?php echo $check['status'] === 'PASS' ? '✓' : '✗'; ?>
                                </span>
                                <?php echo $name; ?>
                            </span>
                        </div>
                        <div class="check-value">
                            Path: <?php echo $check['path']; ?><br>
                            Exists: <?php echo $check['exists']; ?> | Writable: <?php echo $check['writable']; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Database -->
            <div class="check-section">
                <h2>Database</h2>
                
                <!-- Connection -->
                <div class="check-item <?php echo strtolower($checks['database']['status']); ?>">
                    <div class="check-label">
                        <span>
                            <span class="icon <?php echo strtolower($checks['database']['status']); ?>">
                                <?php echo $checks['database']['status'] === 'PASS' ? '✓' : '✗'; ?>
                            </span>
                            Database Connection
                        </span>
                    </div>
                    <div class="check-value"><?php echo $checks['database']['message']; ?></div>
                </div>
                
                <!-- Tables -->
                <?php if ($checks['database']['status'] === 'PASS'): ?>
                    <div class="check-item <?php echo strtolower($checks['db_tables']['status']); ?>">
                        <div class="check-label">Database Tables</div>
                        <?php foreach ($checks['db_tables']['tables'] as $table => $status): ?>
                            <div class="check-value">
                                <span class="icon <?php echo $status === 'EXISTS' ? 'pass' : 'fail'; ?>">
                                    <?php echo $status === 'EXISTS' ? '✓' : '✗'; ?>
                                </span>
                                <?php echo $table; ?> - <?php echo $status; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Admin Account -->
                    <div class="check-item <?php echo strtolower($checks['admin_account']['status']); ?>">
                        <div class="check-label">
                            <span>
                                <span class="icon <?php echo strtolower($checks['admin_account']['status']); ?>">
                                    <?php echo in_array($checks['admin_account']['status'], ['PASS']) ? '✓' : '⚠'; ?>
                                </span>
                                Admin Account
                            </span>
                        </div>
                        <div class="check-value"><?php echo $checks['admin_account']['message']; ?></div>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Errors -->
            <?php if (!empty($errors)): ?>
                <div class="errors">
                    <h3>❌ Errors</h3>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <!-- Warnings -->
            <?php if (!empty($warnings) && empty($errors)): ?>
                <div class="warnings">
                    <h3>⚠️ Warnings</h3>
                    <ul>
                        <?php foreach ($warnings as $warning): ?>
                            <li><?php echo htmlspecialchars($warning); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <!-- Next Steps -->
            <div class="next-steps">
                <h3>📋 Next Steps</h3>
                <?php if (!empty($errors)): ?>
                    <ol>
                        <li>Fix the errors listed above</li>
                        <li>Verify PHP version and extensions are installed</li>
                        <li>Check database credentials in .env file</li>
                        <li>Import database schema from schema.sql</li>
                        <li>Run this check again</li>
                    </ol>
                <?php elseif (!empty($warnings)): ?>
                    <ol>
                        <li>All system requirements are met ✓</li>
                        <li>Visit <a href="setup.php">setup.php</a> to create your administrator account</li>
                        <li>After setup, login at <a href="login.php">login.php</a></li>
                    </ol>
                <?php else: ?>
                    <ol>
                        <li>All system requirements are met ✓</li>
                        <li>Login at <a href="login.php">login.php</a> with your administrator account</li>
                        <li>Start managing members in the application</li>
                    </ol>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
