<?php
/**
 * POST /api/clients/create.php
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

$name = isset($data['name']) ? trim($data['name']) : '';
$phone = isset($data['phone']) ? trim($data['phone']) : '';
$status = isset($data['status']) ? trim($data['status']) : 'new';
$agent_id = isset($data['agent_id']) ? (int)$data['agent_id'] : null;
$notes = isset($data['notes']) ? trim($data['notes']) : '';

if (!$name || !$phone) {
    fail('Name and phone are required.', 400);
    exit;
}

try {
    $db = getDB();

    // agent_id IS the user_id directly — no employees table
    $stmt = $db->prepare("
        INSERT INTO clients (company_id, name, phone, status, assigned_agent_id, notes, last_contact, created_at)
        VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
    ");
    $stmt->execute([
        $company_id,
        $name,
        $phone,
        $status,
        $agent_id,
        $notes
    ]);
    $clientId = $db->lastInsertId();

    createNotification(
        $company_id,
        'system',
        'New Client Added',
        "Client '{$name}' has been added to the system.",
        null,
        (int)$clientId,
        'client'
    );

    ok(['message' => 'Client added successfully', 'client_id' => $clientId]);

} catch (Exception $e) {
    error_log('[CLIENT CREATE ERROR] ' . $e->getMessage());
    fail('Failed to create client: ' . $e->getMessage(), 500);
}
