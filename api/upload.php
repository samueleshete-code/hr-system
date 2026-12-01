<?php
/**
 * Wuludebrihan Sunday School Management System
 * File Upload API — member photos and documents
 */

require_once __DIR__ . '/../app/config/bootstrap.php';

use App\Middleware\Auth;
use App\Helpers\ResponseHelper;
use App\Config\Database;
use App\Services\AuthService;

header('Content-Type: application/json; charset=utf-8');

$user = Auth::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ResponseHelper::error('Method not allowed', 405);
}

try {
    $action   = $_GET['action'] ?? 'photo';
    $memberId = trim($_POST['member_id'] ?? $_GET['member_id'] ?? '');

    if (!$memberId) {
        ResponseHelper::error('Member ID is required', 400);
    }

    // Verify member exists
    $db  = Database::getInstance()->getConnection();
    $chk = $db->prepare('SELECT id FROM members WHERE id=?');
    $chk->execute([$memberId]);
    if (!$chk->fetch()) ResponseHelper::notFound('Member not found');

    switch ($action) {
        case 'photo':
            handlePhotoUpload($memberId, $user, $db);
            break;
        case 'document':
            handleDocumentUpload($memberId, $user, $db);
            break;
        default:
            ResponseHelper::notFound("Unknown action: {$action}");
    }

} catch (\Exception $e) {
    error_log("Upload API Error: " . $e->getMessage());
    ResponseHelper::error('Upload failed', 500);
}

// ── Photo Upload ──────────────────────────────────────────────────────────────
function handlePhotoUpload(string $memberId, array $user, \PDO $db): void
{
    if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        ResponseHelper::error('No photo file provided or upload error', 400);
    }

    $file    = $_FILES['photo'];
    $allowed = ['image/jpeg', 'image/png', 'image/webp'];

    // MIME validation
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, $allowed)) {
        ResponseHelper::error('Invalid file type. Only JPEG, PNG, WEBP allowed', 400);
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        ResponseHelper::error('Photo exceeds 5 MB limit', 400);
    }

    $uploadDir = UPLOAD_DIR . '/photos';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = $memberId . '_photo_' . time() . '.' . $ext;
    $filepath = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        ResponseHelper::error('Failed to save photo', 500);
    }

    // Update member record
    $db->prepare("UPDATE members SET photo_filename=?, photo_path=?, updated_at=NOW() WHERE id=?")
       ->execute([$filename, 'photos/' . $filename, $memberId]);

    // Record in documents table
    $db->prepare("INSERT INTO member_documents (member_id,document_type,file_name,file_path,original_filename,file_size,mime_type,uploaded_by) VALUES (?,?,?,?,?,?,?,?)")
       ->execute([$memberId, 'passport_photo', $filename, 'photos/'.$filename, $file['name'], $file['size'], $mime, $user['user_id']]);

    (new AuthService())->logAudit('PHOTO_UPLOAD', $user['user_id'], $user['user_role'],
        "Photo uploaded for {$memberId}", $_SERVER['REMOTE_ADDR'] ?? 'unknown', $memberId);

    ResponseHelper::success(['filename' => $filename], 'Photo uploaded', 200);
}

// ── Document Upload ───────────────────────────────────────────────────────────
function handleDocumentUpload(string $memberId, array $user, \PDO $db): void
{
    if (!isset($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
        ResponseHelper::error('No document file provided or upload error', 400);
    }

    $file    = $_FILES['document'];
    $docType = trim($_POST['document_type'] ?? 'general');

    $allowedMimes = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'image/jpeg', 'image/png', 'image/webp',
    ];

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, $allowedMimes)) {
        ResponseHelper::error('Invalid file type. PDF, Office docs, and images only', 400);
    }

    if ($file['size'] > 10 * 1024 * 1024) {
        ResponseHelper::error('Document exceeds 10 MB limit', 400);
    }

    $uploadDir = UPLOAD_DIR . '/documents';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $safe     = preg_replace('/[^a-z0-9]/i', '_', $docType);
    $filename = $memberId . '_' . $safe . '_' . time() . '.' . $ext;
    $filepath = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        ResponseHelper::error('Failed to save document', 500);
    }

    $db->prepare("INSERT INTO member_documents (member_id,document_type,file_name,file_path,original_filename,file_size,mime_type,uploaded_by) VALUES (?,?,?,?,?,?,?,?)")
       ->execute([$memberId, $docType, $filename, 'documents/'.$filename, $file['name'], $file['size'], $mime, $user['user_id']]);

    (new AuthService())->logAudit('DOCUMENT_UPLOAD', $user['user_id'], $user['user_role'],
        "Document uploaded for {$memberId}: {$docType}", $_SERVER['REMOTE_ADDR'] ?? 'unknown', $memberId);

    ResponseHelper::success([
        'filename'      => $filename,
        'document_type' => $docType,
    ], 'Document uploaded', 200);
}
