<?php
/**
 * Wuludebrihan Sunday School Management System
 * Application Bootstrap & Initialization
 */

// ── Application path constants ───────────────────────────────────────────────
define('APP_ROOT',          dirname(dirname(dirname(__FILE__))));
define('APP_DIR',           APP_ROOT . '/app');
define('PUBLIC_DIR',        APP_ROOT);
define('STORAGE_DIR',       APP_ROOT . '/storage');
define('PRIVATE_STORAGE_DIR', STORAGE_DIR . '/private');
define('LOG_DIR',           STORAGE_DIR . '/logs');
define('UPLOAD_DIR',        PRIVATE_STORAGE_DIR . '/uploads');

// ── Dynamic web base URL (supports root domains and subfolders) ──────────────
$_docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT']), '/') : '';
$_appRootNorm = rtrim(str_replace('\\', '/', APP_ROOT), '/');
if ($_docRoot !== '' && (strcasecmp($_appRootNorm, $_docRoot) === 0 || stripos($_appRootNorm, $_docRoot . '/') === 0)) {
    $_baseUrl = substr($_appRootNorm, strlen($_docRoot));
    $_baseUrl = ($_baseUrl === '' || $_baseUrl === '/') ? '' : '/' . ltrim($_baseUrl, '/');
} else {
    $_scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    if (str_ends_with($_scriptDir, '/api')) {
        $_scriptDir = substr($_scriptDir, 0, -4);
    }
    $_baseUrl = ($_scriptDir === '' || $_scriptDir === '/') ? '' : $_scriptDir;
}
define('BASE_URL', $_baseUrl);
unset($_docRoot, $_appRootNorm, $_scriptDir, $_baseUrl);

// ── Load .env ────────────────────────────────────────────────────────────────
function loadEnvironment(): void
{
    $envFile = APP_ROOT . '/.env';

    if (!file_exists($envFile)) {
        // Try to copy from .env.example if it exists
        $example = APP_ROOT . '/.env.example';
        if (file_exists($example)) {
            copy($example, $envFile);
        } else {
            die('Configuration error: .env file not found at ' . $envFile .
                '. Please copy .env.example to .env and set your database credentials.');
        }
    }

    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') continue;

        if (str_contains($line, '=')) {
            [$key, $value] = explode('=', $line, 2);
            $key   = trim($key);
            $value = trim($value);

            // Strip surrounding quotes
            if (strlen($value) >= 2) {
                $first = $value[0];
                $last  = $value[-1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                }
            }

            if ($key !== '') {
                putenv("{$key}={$value}");
                $_ENV[$key]    = $value;
                $_SERVER[$key] = $value;
            }
        }
    }
}

loadEnvironment();

// ── App constants from env ───────────────────────────────────────────────────
define('APP_ENV',          getenv('APP_ENV')       ?: 'development');
define('APP_DEBUG',        filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOLEAN));
define('APP_TIMEZONE',     getenv('APP_TIMEZONE')  ?: 'Africa/Addis_Ababa');
define('DEFAULT_LANGUAGE', getenv('DEFAULT_LANGUAGE') ?: 'am');

date_default_timezone_set(APP_TIMEZONE);

// ── Error display ────────────────────────────────────────────────────────────
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
    ini_set('display_errors', '0');
}

// Always log errors
ini_set('log_errors', '1');
ini_set('error_log', LOG_DIR . '/php-errors.log');

// ── Session configuration ────────────────────────────────────────────────────
// IMPORTANT: session ini_set calls MUST happen before session_start().
// If the session is already active (e.g. started by the calling script),
// we skip the ini_set calls to avoid PHP warnings.
if (session_status() === PHP_SESSION_NONE) {
    // These can only be set before the session starts
    ini_set('session.use_strict_mode',  '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly',  '1');
    ini_set('session.cookie_samesite',  'Strict');
    ini_set('session.gc_maxlifetime',   (string)(getenv('SESSION_TIMEOUT') ?: 3600));

    session_start();
}
// If session was already started, the settings were already applied when it
// was first started — no need to re-apply them here.

// ── Autoloader ───────────────────────────────────────────────────────────────
function autoloadApp(string $class): void
{
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) return;

    $relative = substr($class, strlen($prefix));
    $file     = APP_DIR . '/' . str_replace('\\', '/', $relative) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
}

spl_autoload_register('autoloadApp');

// Explicitly require helpers that define global functions.
// These cannot be loaded by the autoloader (which only handles class lookups).
$_langFile     = APP_DIR . DIRECTORY_SEPARATOR . 'helpers' . DIRECTORY_SEPARATOR . 'Lang.php';
$_responseFile = APP_DIR . DIRECTORY_SEPARATOR . 'helpers' . DIRECTORY_SEPARATOR . 'ResponseHelper.php';

if (file_exists($_langFile))     require_once $_langFile;
if (file_exists($_responseFile)) require_once $_responseFile;

unset($_langFile, $_responseFile);

// ── Database connection ───────────────────────────────────────────────────────
// Attempt to connect. On failure, show an actionable error message.
try {
    \App\Config\Database::getInstance();
} catch (\Exception $e) {
    $dbName     = getenv('DB_NAME') ?: 'wuludebrihan_db';
    $dbHost     = getenv('DB_HOST') ?: 'localhost';
    $dbUser     = getenv('DB_USER') ?: 'root';
    $schemaPath = APP_ROOT . DIRECTORY_SEPARATOR . 'schema.sql';
    $envPath    = APP_ROOT . DIRECTORY_SEPARATOR . '.env';
    $sysCheckUrl = BASE_URL . '/system-check.php';
    $setupUrl    = BASE_URL . '/setup.php';

    $hint = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Database Error — Wuludebrihan</title>
<style>
  body{font-family:Segoe UI,Arial,sans-serif;background:#f5f5f5;padding:40px;color:#333}
  .box{background:#fff;border-radius:8px;padding:30px 36px;max-width:680px;
       margin:0 auto;box-shadow:0 2px 12px rgba(0,0,0,.1)}
  h2{color:#c62828;margin-bottom:8px}
  code{background:#f0f0f0;padding:2px 6px;border-radius:3px;font-size:13px}
  ol{margin-left:20px;line-height:2}
  .err{background:#fff3cd;border-left:4px solid #f0ad4e;padding:10px 14px;
       border-radius:4px;font-size:13px;margin:16px 0}
  a{color:#1a5490}
</style></head>
<body><div class="box">
  <h2>⚠ Cannot connect to the database</h2>
  <div class="err"><strong>Error:</strong> {$e->getMessage()}</div>
  <p><strong>Connection details tried:</strong>
     Host <code>{$dbHost}</code> | Database <code>{$dbName}</code> | User <code>{$dbUser}</code></p>
  <h3 style="margin-top:20px">How to fix this:</h3>
  <ol>
    <li>Open <strong>XAMPP Control Panel</strong> and make sure <strong>MySQL</strong> is running (green).</li>
    <li>Open <a href="http://localhost/phpmyadmin/" target="_blank">phpMyAdmin</a>.</li>
    <li>If database <code>{$dbName}</code> does not exist → click <strong>New</strong>, name it
        <code>{$dbName}</code>, collation <code>utf8mb4_unicode_ci</code>, click <strong>Create</strong>.</li>
    <li>Click the <code>{$dbName}</code> database → click the <strong>Import</strong> tab.</li>
    <li>Choose file: <code>{$schemaPath}</code> → click <strong>Go</strong>.</li>
    <li>Return to <a href="{$sysCheckUrl}">system-check.php</a> to verify.</li>
    <li>Then visit <a href="{$setupUrl}">setup.php</a> to create your admin account.</li>
  </ol>
  <p style="margin-top:16px;font-size:12px;color:#888">
    If MySQL uses a password, set <code>DB_PASS=yourpassword</code> in
    <code>{$envPath}</code>
  </p>
</div></body></html>
HTML;

    // Don't die inside an API call — return JSON instead
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    if (str_contains($uri, '/api/')) {
        http_response_code(503);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Database unavailable. Import schema.sql first.',
            'detail'  => APP_DEBUG ? $e->getMessage() : null,
        ]);
        exit;
    }

    echo $hint;
    exit;
}

// ── Security headers (HTML pages only) ───────────────────────────────────────
if (!str_contains(($_SERVER['REQUEST_URI'] ?? ''), '/api/')) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

// ── Current language ──────────────────────────────────────────────────────────
define('CURRENT_LANG', $_SESSION['language'] ?? DEFAULT_LANGUAGE);

// ── Ensure Admin Identity is Updated In Database & Active Session ───────────
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'ADMIN') {
    if (($_SESSION['user_name'] ?? '') === 'ቀሲስ ዳዊት ብርሃኑ' || empty($_SESSION['user_name'])) {
        $_SESSION['user_name']  = 'samuel eshete';
        $_SESSION['user_phone'] = '0991849032';
    }
}
try {
    $dbInstance = \App\Config\Database::getInstance()->getConnection();
    // Update admin_accounts if it still holds the previous placeholder name
    $dbInstance->exec("UPDATE admin_accounts SET full_name = 'samuel eshete', phone = '0991849032' WHERE id = 'ADMIN-01' AND full_name = 'ቀሲስ ዳዊት ብርሃኑ'");
} catch (\Exception $e) {}
