<?php
/**
 * Wuludebrihan Sunday School Management System
 * Member Photo Streamer
 */

require_once __DIR__ . '/../app/config/bootstrap.php';

use App\Config\Database;

$id = $_GET['id'] ?? '';
$filename = $_GET['filename'] ?? '';

$db = Database::getInstance()->getConnection();

if ($id && !$filename) {
    $stmt = $db->prepare("SELECT photo_filename FROM members WHERE id = ?");
    $stmt->execute([$id]);
    $filename = $stmt->fetchColumn();
}

if ($filename) {
    $safeName = basename($filename);
    $paths = [
        UPLOAD_DIR . '/photos/' . $safeName,
        PUBLIC_DIR . '/uploads/photos/' . $safeName,
        PUBLIC_DIR . '/uploads/' . $safeName
    ];

    foreach ($paths as $path) {
        if (file_exists($path) && is_file($path)) {
            $mime = mime_content_type($path) ?: 'image/jpeg';
            header('Content-Type: ' . $mime);
            header('Content-Length: ' . filesize($path));
            header('Cache-Control: public, max-age=86400');
            readfile($path);
            exit;
        }
    }
}

// Fallback: 404
http_response_code(404);
exit;
