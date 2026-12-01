<?php
/**
 * Wuludebrihan Sunday School Management System
 * Entry point — bootstrap handles session, then redirect.
 */
require_once __DIR__ . '/app/config/bootstrap.php';

if (isset($_SESSION['user_id'])) {
    if (($_SESSION['user_role'] ?? '') === 'VISITOR') {
        header('Location: attendance.php');
    } else {
        header('Location: dashboard.php');
    }
} else {
    header('Location: login.php');
}
exit;
