<?php
/**
 * POST /api/deals/close.php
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
$agent_id = (int)$_SESSION['user_id']; 

$json = file_get_contents('php://input');
$data = json_decode($json, true) ?: [];

$deal_id = isset($data['deal_id']) ? (int)$data['deal_id'] : 0;

if (!$deal_id) {
    fail('deal_id is required.', 400);
    exit;
}

try {
    $db = getDB();
    $db->beginTransaction();

    // Verify deal exists and is open
    $stmt = $db->prepare("
        SELECT 
            d.id, d.property_id, d.status, d.deal_value,
            u.name AS agent_name,
            c.name AS client_name
        FROM deals d
        JOIN users u ON u.id = d.agent_id
        JOIN clients c ON c.id = d.client_id
        WHERE d.id = ? AND d.company_id = ?
    ");
    $stmt->execute([$deal_id, $company_id]);
    $deal = $stmt->fetch();

    if (!$deal) {
        fail('Deal not found or does not belong to this company.', 404);
        exit;
    }

    if ($deal['status'] !== 'open') {
        fail('Only open deals can be closed. Current status: ' . $deal['status'], 400);
        exit;
    }

    $property_id = $deal['property_id'];

    // Update deal status to closed
    $stmt = $db->prepare("UPDATE deals SET status = 'closed', closed_at = NOW() WHERE id = ?");
    $stmt->execute([$deal_id]);

    // Update property status to sold
    $stmt = $db->prepare("UPDATE units SET status = 'sold' WHERE id = ?");
    $stmt->execute([$property_id]);

    $db->commit();

    // Notification
    $formattedValue = number_format($deal['deal_value'], 0) . " EGP";
    $notifBody = "Agent ({$deal['agent_name']}) has successfully closed Deal ID #{$deal_id}. Sold for {$formattedValue} by {$deal['client_name']}.";

    createNotification(
        $company_id,
        'deal',
        'Deal Closed!',
        $notifBody,
        null,
        $deal_id,
        'deal'
    );

    ok(['message' => 'Deal closed successfully']);

} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    error_log('[DEAL CLOSE ERROR] ' . $e->getMessage());
    fail('Failed to close deal: ' . $e->getMessage(), 500);
}
