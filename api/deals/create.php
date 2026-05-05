<?php
/**
 * POST /api/deals/create.php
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
$agent_id = (int)$_SESSION['user_id']; // The logged-in user is the agent

$json = file_get_contents('php://input');
$data = json_decode($json, true) ?: [];

$client_id = isset($data['client_id']) ? (int)$data['client_id'] : 0;
$property_id = isset($data['property_id']) ? (int)$data['property_id'] : 0;
$deal_value = isset($data['deal_value']) ? (float)$data['deal_value'] : 0.0;

if (!$client_id || !$property_id) {
    fail('client_id and property_id are required.', 400);
    exit;
}

try {
    $db = getDB();
    $db->beginTransaction();

    // Verify property exists and is available
    $stmt = $db->prepare("SELECT id, name, status FROM units WHERE id = ? AND company_id = ?");
    $stmt->execute([$property_id, $company_id]);
    $unit = $stmt->fetch();

    if (!$unit) {
        fail('Property not found or does not belong to this company.', 404);
        exit;
    }

    if ($unit['status'] !== 'available') {
        fail('Property is not available. Current status: ' . $unit['status'], 400);
        exit;
    }

    // Insert new deal — agent_id IS the user_id (no employees table)
    $stmt = $db->prepare("
        INSERT INTO deals (company_id, agent_id, client_id, property_id, status, deal_value, created_at)
        VALUES (?, ?, ?, ?, 'open', ?, NOW())
    ");
    $stmt->execute([
        $company_id,
        $agent_id,
        $client_id,
        $property_id,
        $deal_value
    ]);
    
    $deal_id = $db->lastInsertId();

    // Update property status to reserved
    $stmt = $db->prepare("UPDATE units SET status = 'reserved' WHERE id = ?");
    $stmt->execute([$property_id]);

    $db->commit();

    // Fetch extra info for notification
    $agentStmt = $db->prepare("SELECT name FROM users WHERE id = ?");
    $agentStmt->execute([$agent_id]);
    $agentName = $agentStmt->fetchColumn() ?: 'Agent';

    $clientStmt = $db->prepare("SELECT name FROM clients WHERE id = ?");
    $clientStmt->execute([$client_id]);
    $clientName = $clientStmt->fetchColumn() ?: 'Client';

    // Notification
    $formattedValue = number_format($deal_value, 0) . " EGP";
    $notifBody = "Agent ({$agentName}) has started a new deal with {$clientName} for property '{$unit['name']}'. Value: {$formattedValue}.";

    createNotification(
        $company_id,
        'deal',
        'New Deal Started',
        $notifBody,
        null,
        $deal_id,
        'deal'
    );

    ok(['message' => 'Deal created successfully', 'deal_id' => $deal_id]);

} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    error_log('[DEAL CREATE ERROR] ' . $e->getMessage());
    fail('Failed to create deal: ' . $e->getMessage(), 500);
}
