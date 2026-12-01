<?php
/**
 * Wuludebrihan Sunday School Management System
 * Logout Handler
 */

require_once __DIR__ . '/../app/config/bootstrap.php';

use App\Services\AuthService;

// Logout
$authService = new AuthService();
$authService->logout();

// Redirect to login page
header('Location: login.php?logged_out=1');
exit;
