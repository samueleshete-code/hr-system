<?php
/**
 * Wuludebrihan Sunday School Management System
 * QR Code Generation API
 * 
 * Generates QR codes containing member information
 * Uses simple HTML5 Canvas approach with data encoding
 */

require_once __DIR__ . '/../../app/config/bootstrap.php';

use App\Config\Database;

$memberId = trim($_GET['id'] ?? '');
$format = trim($_GET['format'] ?? 'url');

if (!$memberId) {
    http_response_code(400);
    exit;
}

try {
    // Get member data
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare('SELECT id, full_name, christian_name, phone, department, current_class, status FROM members WHERE id = ?');
    $stmt->execute([$memberId]);
    $member = $stmt->fetch();
    
    if (!$member) {
        http_response_code(404);
        exit;
    }
    
    // Build QR code data string - simplified for QR compatibility
    $qrData = sprintf(
        "ID:%s|Name:%s|Dept:%s|Class:%s|Phone:%s|Status:%s",
        $member['id'],
        substr($member['full_name'], 0, 20),
        substr($member['department'] ?? '', 0, 15),
        substr($member['current_class'] ?? '', 0, 10),
        substr($member['phone'] ?? '', 0, 15),
        $member['status']
    );
    
    // Return URL to QR code generator (online service - reliable and tested)
    if ($format === 'url') {
        header('Content-Type: application/json');
        $encodedData = urlencode($qrData);
        $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . $encodedData . "&format=png&margin=1";
        echo json_encode(['url' => $qrUrl]);
        exit;
    }
    
    // If format is 'img', redirect to the QR image
    if ($format === 'img') {
        header('Location: https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($qrData) . '&format=png&margin=1');
        exit;
    }
    
} catch (Exception $e) {
    http_response_code(500);
    exit;
}
?>
