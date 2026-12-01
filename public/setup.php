<?php
/**
 * Wuludebrihan Sunday School Management System
 * Initial Admin Setup Wizard
 *
 * One-time page. After the first admin account is created it redirects to login.
 */

require_once __DIR__ . '/../app/config/bootstrap.php';

// Bootstrap already handles DB connection failure with a helpful page.
$db = \App\Config\Database::getInstance()->getConnection();

// If an admin already exists, go straight to login.
$stmt   = $db->query("SELECT COUNT(*) AS cnt FROM admin_accounts");
$exists = (int)($stmt->fetch()['cnt'] ?? 0);
if ($exists > 0) {
    header('Location: login.php');
    exit;
}

$error   = '';
$success = '';

// ── Handle form submission ────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName        = trim($_POST['full_name']        ?? '');
    $phone           = trim($_POST['phone']            ?? '');
    $email           = trim($_POST['email']            ?? '');
    $password        = $_POST['password']              ?? '';
    $passwordConfirm = $_POST['password_confirm']      ?? '';
    $title           = trim($_POST['title']            ?? '');

    if (!$fullName) {
        $error = 'Full name is required';
    } elseif (!$phone) {
        $error = 'Phone number is required';
    } elseif (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Valid email address is required';
    } elseif (strlen($password) < 12) {
        $error = 'Password must be at least 12 characters';
    } elseif ($password !== $passwordConfirm) {
        $error = 'Passwords do not match';
    } elseif (!$title) {
        $error = 'Title / position is required';
    } else {
        try {
            $authService  = new \App\Services\AuthService();
            $passwordHash = $authService->hashPassword($password);

            $stmt = $db->prepare(
                "INSERT INTO admin_accounts (id, full_name, phone, email, password_hash, title)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute(['ADMIN-01', $fullName, $phone, $email, $passwordHash, $title]);

            // Seed system settings with admin phone
            $db->prepare("UPDATE system_settings SET updated_at=NOW()")->execute();

            $success = 'Administrator account created! Redirecting to login…';
            header('Refresh: 2; url=login.php');

        } catch (\Exception $e) {
            $error = 'Error creating account: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Initial Setup — ውሉደ ብርሃን</title>
    <style>
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1a5490 0%, #0d3a66 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .box {
            background: white;
            border-radius: 10px;
            box-shadow: 0 12px 40px rgba(0,0,0,0.25);
            max-width: 500px;
            width: 100%;
            padding: 40px;
        }
        .logo {
            text-align: center;
            margin-bottom: 28px;
        }
        .logo .icon {
            width: 50px; height: 50px;
            background: linear-gradient(135deg,#1a5490,#0d3a66);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; color: white;
            margin: 0 auto 12px;
        }
        .logo h1 { font-size: 20px; color: #1a5490; font-weight: 700; }
        .logo p  { font-size: 13px; color: #666; margin-top: 4px; }
        .alert {
            padding: 11px 14px;
            border-radius: 6px;
            font-size: 13px;
            margin-bottom: 18px;
            border-left: 4px solid;
        }
        .alert-error   { background:#f8d7da; color:#721c24; border-color:#dc3545; }
        .alert-success { background:#d4edda; color:#155724; border-color:#28a745; }
        .reqs {
            background: #e7f3ff;
            border-left: 3px solid #1a5490;
            padding: 10px 14px;
            font-size: 12.5px;
            border-radius: 4px;
            margin-bottom: 18px;
            line-height: 1.8;
        }
        .reqs ul { padding-left: 18px; }
        .form-group { margin-bottom: 16px; }
        label { display:block; font-size:13px; font-weight:600; color:#333; margin-bottom:6px; }
        input {
            width: 100%; padding: 11px 13px;
            border: 1px solid #ddd; border-radius: 6px;
            font-size: 14px; font-family: inherit;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        input:focus {
            outline: none; border-color: #1a5490;
            box-shadow: 0 0 0 3px rgba(26,84,144,0.1);
        }
        .btn {
            width: 100%; padding: 13px;
            background: linear-gradient(135deg,#1a5490,#0d3a66);
            color: white; border: none; border-radius: 6px;
            font-size: 15px; font-weight: 700; cursor: pointer;
            transition: transform 0.15s, box-shadow 0.15s;
            font-family: inherit;
        }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(26,84,144,.35); }
        .note {
            background: #fff3cd; border-left: 3px solid #ffc107;
            padding: 10px 14px; font-size: 12px; color: #856404;
            border-radius: 4px; margin-top: 16px; line-height: 1.6;
        }
    </style>
</head>
<body>
<div class="box">
    <div class="logo">
        <div class="icon">✝</div>
        <h1>ውሉደ ብርሃን ሰንበት ትምህርት ቤት</h1>
        <p>Wuludebrihan Sunday School — Initial Setup</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error">⚠ <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">✔ <?php echo htmlspecialchars($success); ?></div>
    <?php else: ?>

    <div class="reqs">
        <strong>Password Requirements:</strong>
        <ul>
            <li>At least 12 characters</li>
            <li>Mix of letters, numbers and symbols</li>
        </ul>
    </div>

    <form method="POST">
        <div class="form-group">
            <label>Full Name (ሙሉ ስም)</label>
            <input type="text" name="full_name" required
                   placeholder="ቀሲስ ዳዊት ብርሃኑ"
                   value="<?php echo htmlspecialchars($_POST['full_name'] ?? 'ቀሲስ ዳዊት ብርሃኑ'); ?>">
        </div>
        <div class="form-group">
            <label>Phone Number (ስልክ)</label>
            <input type="tel" name="phone" required
                   placeholder="+251 911 556 677"
                   value="<?php echo htmlspecialchars($_POST['phone'] ?? '+251 911 556 677'); ?>">
        </div>
        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" required
                   placeholder="admin@wuludebrihan.org"
                   value="<?php echo htmlspecialchars($_POST['email'] ?? 'admin@wuludebrihan.org'); ?>">
        </div>
        <div class="form-group">
            <label>Title / Position (የኃላፊነት ድርሻ)</label>
            <input type="text" name="title" required
                   placeholder="የሰንበት ት/ቤት ዋና ጸሐፊና አስተዳዳሪ"
                   value="<?php echo htmlspecialchars($_POST['title'] ?? 'የሰንበት ት/ቤት ዋና ጸሐፊና አስተዳዳሪ'); ?>">
        </div>
        <div class="form-group">
            <label>Password (ይለፍ ቃል)</label>
            <input type="password" name="password" required
                   placeholder="Minimum 12 characters"
                   value="<?php echo htmlspecialchars($_POST['password'] ?? 'admin@wuludebrihan'); ?>">
        </div>
        <div class="form-group">
            <label>Confirm Password</label>
            <input type="password" name="password_confirm" required
                   placeholder="Re-enter password"
                   value="<?php echo htmlspecialchars($_POST['password_confirm'] ?? 'admin@wuludebrihan'); ?>">
        </div>
        <button type="submit" class="btn">Create Administrator Account</button>
    </form>

    <div class="note">
        ⓘ This page is only accessible once. After the admin account is created it will
        redirect to login automatically. Keep your credentials in a secure location.
    </div>

    <?php endif; ?>
</div>
</body>
</html>
