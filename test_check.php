<?php
require_once __DIR__ . '/app/config/bootstrap.php';
use App\Config\Database;

try {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->query("SELECT DISTINCT current_class FROM members");
    $classes = $stmt->fetchAll(\PDO::FETCH_COLUMN);

    $stmt = $db->query("SELECT id, full_name, current_class FROM members LIMIT 30");
    $sample = $stmt->fetchAll();

    file_put_contents(__DIR__ . '/test_output.json', json_encode([
        'classes' => $classes,
        'sample' => $sample
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    echo "SUCCESS";
} catch (\Exception $e) {
    file_put_contents(__DIR__ . '/test_output.json', json_encode(['error' => $e->getMessage()]));
    echo "ERROR";
}
