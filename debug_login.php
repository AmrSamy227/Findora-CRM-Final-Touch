<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/api/_core/db.php';

header('Content-Type: application/json');

try {
    $db = getDB();
    $tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    
    echo json_encode([
        'success' => true,
        'database' => DB_NAME,
        'tables' => $tables,
        'php_version' => PHP_VERSION,
        'session_active' => (session_status() === PHP_SESSION_ACTIVE)
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
