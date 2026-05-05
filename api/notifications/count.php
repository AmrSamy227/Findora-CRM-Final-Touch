<?php
/**
 * GET /api/notifications/count.php
 * Get unread notifications count for the current user/company.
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
        SELECT COUNT(*) FROM notifications 
        WHERE company_id = ? AND (user_id = ? OR user_id IS NULL) AND is_read = 0
    ");
    $stmt->execute([$company_id, $user_id]);
    $unreadCount = (int)$stmt->fetchColumn();

    ok(['unread_count' => $unreadCount]);

} catch (Exception $e) {
    error_log('[NOTIFICATIONS COUNT ERROR] ' . $e->getMessage());
    fail('Failed to load notification count: ' . $e->getMessage(), 500);
}
