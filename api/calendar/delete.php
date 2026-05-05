<?php
/**
 * POST /api/calendar/delete.php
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

$json = file_get_contents('php://input');
$data = json_decode($json, true) ?: [];

$id = isset($data['id']) ? (int)$data['id'] : 0;

if (!$id) {
    fail('Event ID is required.', 400);
    exit;
}

try {
    $db = getDB();

    $stmt = $db->prepare("DELETE FROM calendar_events WHERE id = ? AND company_id = ?");
    $stmt->execute([$id, $company_id]);

    if ($stmt->rowCount() === 0) {
        fail('Event not found or already deleted.', 404);
        exit;
    }

    ok(['message' => 'Event deleted successfully']);

} catch (Exception $e) {
    error_log('[CALENDAR DELETE ERROR] ' . $e->getMessage());
    fail('Failed to delete event: ' . $e->getMessage(), 500);
}
