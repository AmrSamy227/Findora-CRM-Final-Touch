<?php
/**
 * POST /api/notifications/delete.php
 * Delete one or all notifications for the current user/company.
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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

$json = file_get_contents('php://input');
$data = json_decode($json, true) ?: [];

$id = isset($data['id']) ? (int)$data['id'] : 0; // if 0, delete all

try {
    $db = getDB();

    if ($id) {
        $stmt = $db->prepare("
            DELETE FROM notifications 
            WHERE id = ? AND company_id = ? AND (user_id = ? OR user_id IS NULL)
        ");
        $stmt->execute([$id, $company_id, $user_id]);
    } else {
        $stmt = $db->prepare("
            DELETE FROM notifications 
            WHERE company_id = ? AND (user_id = ? OR user_id IS NULL)
        ");
        $stmt->execute([$company_id, $user_id]);
    }

    ok(['message' => 'Notifications deleted successfully']);

} catch (Exception $e) {
    error_log('[NOTIFICATIONS DELETE ERROR] ' . $e->getMessage());
    fail('Failed to delete notifications: ' . $e->getMessage(), 500);
}
