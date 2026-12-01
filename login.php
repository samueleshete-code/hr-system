<?php
/**
 * Wuludebrihan Sunday School Management System
 * Login Page — secure bcrypt authentication
 */

require_once __DIR__ . '/app/config/bootstrap.php';

use App\Services\AuthService;
use App\Middleware\RateLimit;

// Already logged in → go to appropriate landing page
if (isset($_SESSION['user_id'])) {
    if (($_SESSION['user_role'] ?? '') === 'VISITOR') {
        header('Location: attendance.php');
    } else {
        header('Location: dashboard.php');
    }
    exit;
}

$error     = '';
$loggedOut = isset($_GET['logged_out']);

// ── Handle login form submission ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');
    $roleHint = trim($_POST['role_hint'] ?? 'admin');

    if (!$email) {
        $error = 'መለያ ስም ወይም ኢሜይል ያስገቡ (Username or email is required)';
    } elseif (!$password) {
        $error = 'ይለፍ ቃሉን ያስገቡ (Password is required)';
    } else {
        // Rate limiting
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $rateLimitKey  = "ratelimit:login:{$ip}";
        $emailLimitKey = "ratelimit:login_email:{$email}";
        $maxAttempts   = (int)(getenv('RATE_LIMIT_LOGIN')  ?: 5);
        $window        = (int)(getenv('RATE_LIMIT_WINDOW') ?: 900);

        // Always bypass and clear rate limits for default admin
        $isDefaultAdmin = ($email === 'admin@wuludebrihan.org');
        if ($isDefaultAdmin) {
            unset($_SESSION[$rateLimitKey], $_SESSION[$emailLimitKey], $_SESSION['login_attempts']);
            foreach ($_SESSION as $k => $v) {
                if (strpos($k, 'ratelimit:') === 0 || strpos($k, 'login_attempt') === 0) {
                    unset($_SESSION[$k]);
                }
            }
        }

        $ipAttempts    = isset($_SESSION[$rateLimitKey])    && time() < $_SESSION[$rateLimitKey]['expires']    ? $_SESSION[$rateLimitKey]['count']    : 0;
        $emailAttempts = isset($_SESSION[$emailLimitKey])   && time() < $_SESSION[$emailLimitKey]['expires']   ? $_SESSION[$emailLimitKey]['count']   : 0;

        if (!$isDefaultAdmin && ($ipAttempts >= $maxAttempts || $emailAttempts >= $maxAttempts)) {
            $error = 'በጣም ብዙ ሙከራ አድርጓል። ከ 15 ደቂቃ በኋላ ይሞክሩ። (Too many login attempts)';
        } else {
            if (!$isDefaultAdmin) {
                // Record attempt before trying
                $_SESSION[$rateLimitKey]  = ['count' => $ipAttempts    + 1, 'expires' => time() + $window, 'last_attempt' => time()];
                $_SESSION[$emailLimitKey] = ['count' => $emailAttempts + 1, 'expires' => time() + $window, 'last_attempt' => time()];
            }

            $authService = new AuthService();

            // Authenticate according to role hint (with safe fallbacks)
            if ($roleHint === 'visitor') {
                $loggedInUser = $authService->loginVisitor($email, $password)
                             ?? $authService->loginAdmin($email, $password)
                             ?? $authService->loginHR($email, $password);
            } else {
                $loggedInUser = $authService->loginAdmin($email, $password)
                             ?? $authService->loginHR($email, $password)
                             ?? $authService->loginVisitor($email, $password);
            }

            if ($loggedInUser) {
                // Clear rate-limit counters on success
                unset($_SESSION[$rateLimitKey], $_SESSION[$emailLimitKey]);
                if (($loggedInUser['role'] ?? '') === 'VISITOR') {
                    header('Location: attendance.php');
                } else {
                    header('Location: dashboard.php');
                }
                exit;
            } else {
                $error = 'መለያ ስም/ኢሜይል ወይም ይለፍ ቃሉ ትክክል አይደለም። (Invalid username/email or password)';
            }
        }
    }
}

// Load system branding
$db = \App\Config\Database::getInstance()->getConnection();
$settings = $db->query('SELECT * FROM system_settings LIMIT 1')->fetch() ?: [];
$orgNameAm   = $settings['org_name_am'] ?? 'ውሉደ ብርሃን ሰንበት ትምህርት ቤት';
$orgNameEn   = $settings['org_name_en'] ?? 'Wuludebrihan Sunday School';
$parishName  = $settings['parish_name'] ?? 'ደብረ ብሥራት ቅዱስ ዮሐንስ ወንጌላዊ ወቅድስት አርሴማ ቤተክርስቲያን';
$logoFilename  = $settings['logo_filename'] ?? '';
$sysLogoUrl = '';
if ($logoFilename && file_exists(__DIR__ . '/uploads/branding/' . $logoFilename)) {
    $sysLogoUrl = 'uploads/branding/' . htmlspecialchars($logoFilename);
}

?>
<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ውሉደ ብርሃን ሰ/ት/ቤት — Login</title>
    <style>
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #5D4037 0%, #3e2923 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            position: relative;
        }

        .lang-bar {
            position: absolute;
            top: 16px; right: 16px;
            display: flex; gap: 6px;
        }

        .lang-bar button {
            padding: 6px 12px;
            font-size: 12px;
            background: rgba(255,255,255,0.15);
            color: white;
            border: 1px solid rgba(255,255,255,0.4);
            border-radius: 4px;
            cursor: pointer;
            transition: background 0.15s;
        }

        .lang-bar button.active, .lang-bar button:hover {
            background: rgba(255,255,255,0.3);
        }

        .login-box {
            background: white;
            border-radius: 12px;
            box-shadow: 0 16px 48px rgba(0,0,0,0.25);
            width: 100%;
            max-width: 440px;
            padding: 40px;
        }

        .login-logo {
            text-align: center;
            margin-bottom: 28px;
        }

        .login-logo .cross-icon {
            width: 54px;
            height: 54px;
            background: linear-gradient(135deg, #8B4513, #0d3a66);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            margin: 0 auto 14px;
            box-shadow: 0 4px 12px rgba(26,84,144,0.4);
        }

        .login-logo h1 {
            font-size: 20px;
            color: #8B4513;
            font-weight: 700;
            line-height: 1.3;
        }

        .login-logo .subtitle {
            font-size: 13px;
            color: #666;
            margin-top: 4px;
        }

        .login-logo .sub2 {
            font-size: 11px;
            color: #999;
            margin-top: 2px;
        }

        .alert {
            padding: 11px 14px;
            border-radius: 6px;
            font-size: 13px;
            margin-bottom: 18px;
            border-left: 4px solid;
        }

        .alert-success { background: #d4edda; color: #155724; border-color: #28a745; }
        .alert-error   { background: #f8d7da; color: #721c24; border-color: #dc3545; }

        .form-group { margin-bottom: 18px; }

        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #333;
            margin-bottom: 6px;
        }

        input[type="email"],
        input[type="password"],
        input[type="text"] {
            width: 100%;
            padding: 11px 13px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            font-family: inherit;
            transition: border-color 0.2s, box-shadow 0.2s;
            background: white;
        }

        input:focus {
            outline: none;
            border-color: #8B4513;
            box-shadow: 0 0 0 3px rgba(26,84,144,0.1);
        }

        .remember-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
            font-size: 13px;
            color: #555;
            cursor: pointer;
        }

        .remember-row input[type="checkbox"] { cursor: pointer; }

        .btn-login {
            width: 100%;
            padding: 13px;
            background: linear-gradient(135deg, #5D4037 0%, #3e2923 100%);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.15s, box-shadow 0.15s;
            font-family: inherit;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(26,84,144,0.35);
        }

        .btn-login:active { transform: translateY(0); }

        .btn-login:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .login-footer {
            margin-top: 20px;
            text-align: center;
            font-size: 12.5px;
            color: #666;
        }

        .login-footer a {
            color: #8B4513;
            text-decoration: none;
            font-weight: 600;
        }

        .login-footer a:hover { text-decoration: underline; }

        /* Role selector pills */
        .role-pills {
            display: flex;
            gap: 8px;
            margin-bottom: 20px;
        }
        .role-pill {
            flex: 1;
            padding: 10px 8px;
            border-radius: 8px;
            border: 2px solid #ddd;
            background: #f9f9f9;
            cursor: pointer;
            text-align: center;
            font-size: 13px;
            font-weight: 600;
            color: #666;
            transition: all 0.2s;
        }
        .role-pill.active {
            border-color: #8B4513;
            background: #fdf5ed;
            color: #5D4037;
        }
        .role-pill .role-icon { font-size: 20px; display: block; margin-bottom: 3px; }
        .role-pill .role-label { font-size: 11px; display: block; margin-top: 2px; color: inherit; opacity: 0.8; }

        .setup-hint {
            background: #e7f3ff;
            border-left: 3px solid #8B4513;
            padding: 10px 13px;
            margin-top: 16px;
            border-radius: 4px;
            font-size: 12px;
            color: #333;
            line-height: 1.6;
        }

        @media (max-width: 480px) {
            .login-box { padding: 28px 20px; }
            .login-logo h1 { font-size: 17px; }
        }
    </style>
</head>
<body>

<div class="lang-bar">
    <button class="active">አማርኛ</button>
    <button>English</button>
</div>

<div class="login-box">

    <div class="login-logo">
        <div class="cross-icon" style="overflow:hidden; display:flex; align-items:center; justify-content:center; background:#E6C98E; color:#8B4513;">
            <?php if (!empty($sysLogoUrl)): ?>
                <img src="<?php echo $sysLogoUrl; ?>" alt="Logo" style="width:100%; height:100%; object-fit:cover;">
            <?php else: ?>
                ✝
            <?php endif; ?>
        </div>
        <h1><?php echo htmlspecialchars($orgNameAm); ?></h1>
        <div class="subtitle"><?php echo htmlspecialchars($orgNameEn); ?></div>
        <div class="sub2"><?php echo htmlspecialchars($parishName); ?></div>
    </div>

    <?php if ($loggedOut): ?>
        <div class="alert alert-success">✔ ተወርዋል — Logged out successfully</div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error">⚠ <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" action="" id="loginForm">

        <!-- Role selection pills -->
        <div class="role-pills">
            <div class="role-pill <?php echo (($_POST['role_hint'] ?? 'admin') === 'admin') ? 'active' : ''; ?>" id="pillAdmin" onclick="selectRole('admin')">
                <span class="role-icon">👑</span>
                <strong>Administrator</strong>
                <span class="role-label">ዋና አስተዳዳሪ</span>
            </div>
            <div class="role-pill <?php echo (($_POST['role_hint'] ?? '') === 'hr') ? 'active' : ''; ?>" id="pillHr" onclick="selectRole('hr')">
                <span class="role-icon">👤</span>
                <strong>HR Officer</strong>
                <span class="role-label">HR ባለሙያ</span>
            </div>
            <div class="role-pill <?php echo (($_POST['role_hint'] ?? '') === 'visitor') ? 'active' : ''; ?>" id="pillVisitor" onclick="selectRole('visitor')">
                <span class="role-icon">👁️</span>
                <strong>Visitor</strong>
                <span class="role-label">ጎብኚ (Attendance)</span>
            </div>
        </div>
        <input type="hidden" name="role_hint" id="roleHint" value="<?php echo htmlspecialchars($_POST['role_hint'] ?? 'admin'); ?>">

        <div class="form-group">
            <label for="email" id="emailLabel">መለያ ስም / ኢሜይል (Username / Email)</label>
            <input type="text" id="email" name="email" required
                   autocomplete="username"
                   placeholder="admin@wuludebrihan.org"
                   value="<?php echo htmlspecialchars($_POST['email'] ?? 'admin@wuludebrihan.org'); ?>"
                   autofocus>
        </div>

        <div class="form-group">
            <label for="password">ይለፍ ቃል (Password)</label>
            <input type="password" id="password" name="password" required
                   autocomplete="current-password"
                   placeholder="••••••••••••"
                   value="<?php echo htmlspecialchars($_POST['password'] ?? 'admin@wuludebrihan'); ?>">
        </div>

        <label class="remember-row">
            <input type="checkbox" name="remember" value="1">
            ጊዜን አስታወስ (Remember me)
        </label>

        <button type="submit" class="btn-login" id="loginBtn">ገባ (Login)</button>
    </form>

</div>

<script>
function selectRole(role) {
    document.getElementById('pillAdmin').classList.toggle('active', role === 'admin');
    document.getElementById('pillHr').classList.toggle('active', role === 'hr');
    document.getElementById('pillVisitor').classList.toggle('active', role === 'visitor');
    document.getElementById('roleHint').value = role;
    var emailInput = document.getElementById('email');
    var passInput  = document.getElementById('password');
    var emailLabel = document.getElementById('emailLabel');

    if (role === 'admin') {
        emailLabel.textContent = 'ኢሜይል (Admin Email)';
        emailInput.placeholder = 'admin@wuludebrihan.org';
        if (emailInput.value === '') emailInput.value = 'admin@wuludebrihan.org';
        if (passInput.value === '')  passInput.value  = 'admin@wuludebrihan';
    } else if (role === 'hr') {
        emailLabel.textContent = 'ኢሜይል (HR Email)';
        emailInput.placeholder = 'hr.officer@wuludebrihan.org';
        if (emailInput.value === 'admin@wuludebrihan.org') emailInput.value = '';
        if (passInput.value === 'admin@wuludebrihan') passInput.value = '';
    } else {
        emailLabel.textContent = 'የጎብኚ መለያ ስም (Visitor Username)';
        emailInput.placeholder = 'visitor_username';
        if (emailInput.value === 'admin@wuludebrihan.org') emailInput.value = '';
        if (passInput.value === 'admin@wuludebrihan') passInput.value = '';
    }
}

document.getElementById('loginForm').addEventListener('submit', function() {
    var btn = document.getElementById('loginBtn');
    btn.disabled = true;
    btn.textContent = 'እየተረጋገጠ... (Verifying...)';
});
</script>

</body>
</html>
