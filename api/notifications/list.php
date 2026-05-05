<?php
/**
 * GET /api/notifications/list.php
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
$user_id = (int)$_SESSION['user_id'];

try {
    $db = getDB();

    $stmt = $db->prepare("
        SELECT * FROM notifications 
        WHERE company_id = ? AND (user_id = ? OR user_id IS NULL)
        ORDER BY created_at DESC
        LIMIT 50
    ");
    $stmt->execute([$company_id, $user_id]);
    $notifications = $stmt->fetchAll();

    ok(['notifications' => $notifications]);

} catch (Exception $e) {
    error_log('[NOTIFICATIONS LIST ERROR] ' . $e->getMessage());
    fail('Failed to load notifications: ' . $e->getMessage(), 500);
}
