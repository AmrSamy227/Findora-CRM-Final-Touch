<?php
/**
 * POST /api/deals/mark-lost.php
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
    $stmt = $db->prepare("SELECT id, property_id, status FROM deals WHERE id = ? AND company_id = ?");
    $stmt->execute([$deal_id, $company_id]);
    $deal = $stmt->fetch();

    if (!$deal) {
        fail('Deal not found or does not belong to this company.', 404);
        exit;
    }

    if ($deal['status'] !== 'open') {
        fail('Only open deals can be marked as lost. Current status: ' . $deal['status'], 400);
        exit;
    }

    $property_id = $deal['property_id'];

    // Update deal status to lost
    $stmt = $db->prepare("UPDATE deals SET status = 'lost', closed_at = NOW() WHERE id = ?");
    $stmt->execute([$deal_id]);

    // Update property status to available and reset assigned_agent_id
    $stmt = $db->prepare("UPDATE units SET status = 'available', assigned_agent_id = NULL WHERE id = ?");
    $stmt->execute([$deal['property_id']]);

    $db->commit();

    // Notification
    createNotification(
        $company_id,
        'deal',
        'Deal Marked as Lost',
        "Deal ID #{$deal_id} has been marked as lost.",
        null,
        $deal_id,
        'deal'
    );

    ok(['message' => 'Deal marked as lost successfully']);

} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    error_log('[DEAL LOST ERROR] ' . $e->getMessage());
    fail('Failed to mark deal as lost: ' . $e->getMessage(), 500);
}
