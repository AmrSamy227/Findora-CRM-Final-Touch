<?php
/**
 * POST /api/clients/delete.php
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/notifications.php';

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
    fail('ID is required.', 400);
    exit;
}

try {
    $db = getDB();

    $stmt = $db->prepare("SELECT name FROM clients WHERE id = ? AND company_id = ?");
    $stmt->execute([$id, $company_id]);
    $client = $stmt->fetch();
    if (!$client) {
        fail('Client not found.', 404);
        exit;
    }

    $stmt = $db->prepare("
        UPDATE clients 
        SET deleted_at = NOW(), updated_at = NOW()
        WHERE id = ? AND company_id = ?
    ");
    $stmt->execute([$id, $company_id]);

    if ($stmt->rowCount() === 0) {
        fail('Client not found.', 404);
        exit;
    }

    createNotification(
        $company_id,
        'system',
        'Client Removed',
        "Client '{$client['name']}' has been deleted from the system.",
        null,
        null,
        'client'
    );

    ok(['message' => 'Client deleted successfully']);

} catch (Exception $e) {
    error_log('[CLIENT DELETE ERROR] ' . $e->getMessage());
    fail('Failed to delete client: ' . $e->getMessage(), 500);
}
