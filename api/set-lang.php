<?php
/**
 * Language switcher — sets session language and redirects back
 */
require_once __DIR__ . '/../app/config/bootstrap.php';

$lang = $_GET['lang'] ?? 'am';
if (!in_array($lang, ['am', 'en'])) $lang = 'am';

$_SESSION['language'] = $lang;

// Redirect back to referrer or dashboard
$back = $_SERVER['HTTP_REFERER'] ?? '../dashboard.php';
header('Location: ' . $back);
exit;
