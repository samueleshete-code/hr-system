<?php
/**
 * One-time admin password reset tool
 * DELETE THIS FILE IMMEDIATELY AFTER USE
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/../app/config/bootstrap.php';

$db = \App\Config\Database::getInstance()->getConnection();

// Show current admin_accounts rows
echo '<pre style="font:14px monospace;padding:20px;">';
echo "=== CURRENT admin_accounts ===\n";
$rows = $db->query("SELECT id, full_name, email, LEFT(password_hash,20) AS hash_preview, LENGTH(password_hash) AS hash_len FROM admin_accounts")->fetchAll();
foreach ($rows as $r) {
    print_r($r);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');
    $name     = trim($_POST['name']     ?? 'ቀሲስ ዳዊት ብርሃኑ');
    $phone    = trim($_POST['phone']    ?? '+251 911 556 677');
    $title    = trim($_POST['title']    ?? 'የሰንበት ት/ቤት ዋና ጸሐፊና አስተዳዳሪ');

    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "\nERROR: Valid email required\n";
    } elseif (strlen($password) < 12) {
        echo "\nERROR: Password must be at least 12 characters\n";
    } else {
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        // Delete any existing admin and re-insert with correct bcrypt hash
        $db->exec("DELETE FROM admin_accounts");
        $stmt = $db->prepare("INSERT INTO admin_accounts (id, full_name, phone, title, email, password_hash) VALUES (?,?,?,?,?,?)");
        $stmt->execute(['ADMIN-01', $name, $phone, $title, $email, $hash]);

        echo "\n=== SUCCESS ===\n";
        echo "Admin account created with bcrypt hash.\n";
        echo "Email:    $email\n";
        echo "Hash len: " . strlen($hash) . " chars (should be 60)\n";
        echo "Hash OK:  " . (password_verify($password, $hash) ? 'YES' : 'NO') . "\n";
        echo "\nDELETE this file now, then login at /wuludebirhan/public/login.php\n";
    }
}
echo '</pre>';
?>
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><title>Fix Admin Password</title>
<style>
body{font-family:Segoe UI,Arial,sans-serif;background:#f5f5f5;padding:30px}
.box{background:#fff;padding:28px;border-radius:8px;max-width:480px;box-shadow:0 2px 12px rgba(0,0,0,.1)}
h2{color:#c62828;margin-bottom:16px}
label{display:block;font-weight:600;font-size:13px;margin-bottom:5px;color:#333}
input{width:100%;padding:10px 12px;border:1px solid #ddd;border-radius:5px;font-size:14px;margin-bottom:14px;box-sizing:border-box}
input:focus{outline:none;border-color:#1a5490;box-shadow:0 0 0 3px rgba(26,84,144,.1)}
button{width:100%;padding:12px;background:#1a5490;color:#fff;border:none;border-radius:5px;font-size:15px;font-weight:700;cursor:pointer}
button:hover{background:#0d3a66}
.warn{background:#fff3cd;border-left:3px solid #ffc107;padding:10px 14px;font-size:12px;border-radius:4px;margin-bottom:16px;color:#856404}
</style></head>
<body>
<div class="box">
    <h2>🔑 Reset Admin Account</h2>
    <div class="warn">⚠ This tool rewrites the admin account with a correct bcrypt password.<br>
    <strong>Delete this file immediately after use.</strong></div>
    <form method="POST">
        <label>Full Name (ሙሉ ስም)</label>
        <input type="text" name="name" value="ቀሲስ ዳዊት ብርሃኑ" required>

        <label>Phone</label>
        <input type="tel" name="phone" value="+251 911 556 677">

        <label>Title</label>
        <input type="text" name="title" value="የሰንበት ት/ቤት ዋና ጸሐፊና አስተዳዳሪ">

        <label>Email (this becomes your login username)</label>
        <input type="email" name="email" value="admin@wuludebrihan.org" required>

        <label>New Password (minimum 12 characters)</label>
        <input type="password" name="password" placeholder="Choose a strong password" required>

        <button type="submit">Create / Reset Admin Account</button>
    </form>
</div>
</body>
</html>
