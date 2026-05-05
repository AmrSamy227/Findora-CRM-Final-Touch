<?php
/**
 * GET /api/clients/list.php
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    fail('Method not allowed', 405);
    exit;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || !isset($_SESSION['company_id'])) {
    fail('Unauthorized', 401);
    exit;
}

$company_id = (int)$_SESSION['company_id'];

try {
    $db = getDB();

    $stmt = $db->prepare("
        SELECT c.*, u.name as agent_name 
        FROM clients c
        LEFT JOIN users u ON c.assigned_agent_id = u.id
        WHERE c.company_id = ? AND c.deleted_at IS NULL
        ORDER BY c.id DESC
    ");
    $stmt->execute([$company_id]);
    $clients = $stmt->fetchAll();

    ok(['clients' => $clients]);

} catch (Exception $e) {
    error_log('[CLIENTS LIST ERROR] ' . $e->getMessage());
    fail('Failed to load clients: ' . $e->getMessage(), 500);
}
