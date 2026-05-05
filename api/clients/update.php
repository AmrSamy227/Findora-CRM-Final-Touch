<?php
/**
 * POST /api/clients/update.php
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
$name = isset($data['name']) ? trim($data['name']) : '';
$phone = isset($data['phone']) ? trim($data['phone']) : '';
$status = isset($data['status']) ? trim($data['status']) : 'new';
$agent_id = isset($data['agent_id']) ? (int)$data['agent_id'] : null;
$notes = isset($data['notes']) ? trim($data['notes']) : '';

if (!$id || !$name || !$phone) {
    fail('ID, Name, and phone are required.', 400);
    exit;
}

try {
    $db = getDB();

    // agent_id IS the user_id directly — no employees table
    $stmt = $db->prepare("
        UPDATE clients 
        SET name = ?, phone = ?, status = ?, assigned_agent_id = ?, notes = ?, last_contact = NOW(), updated_at = NOW()
        WHERE id = ? AND company_id = ? AND deleted_at IS NULL
    ");
    $stmt->execute([
        $name,
        $phone,
        $status,
        $agent_id,
        $notes,
        $id,
        $company_id
    ]);

    if ($stmt->rowCount() === 0) {
        fail('Client not found or no changes made.', 404);
        exit;
    }

    ok(['message' => 'Client updated successfully']);

} catch (Exception $e) {
    error_log('[CLIENT UPDATE ERROR] ' . $e->getMessage());
    fail('Failed to update client: ' . $e->getMessage(), 500);
}
