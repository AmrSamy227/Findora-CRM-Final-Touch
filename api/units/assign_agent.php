<?php
/**
 * POST /api/units/assign_agent.php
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
$user_id = (int)$_SESSION['user_id'];

$json = file_get_contents('php://input');
$data = json_decode($json, true) ?: [];

$property_id = isset($data['property_id']) ? (int)$data['property_id'] : 0;
// If action is assign, assign current user. If action is clear, set to null.
$action = isset($data['action']) ? $data['action'] : 'assign';

if (!$property_id) {
    fail('property_id is required.', 400);
    exit;
}

try {
    $db = getDB();

    $emp_id = null;
    if ($action === 'assign') {
        $emp_id = $user_id; // agents ARE users — no employees table needed
    }

    $stmt = $db->prepare("
        UPDATE units 
        SET assigned_agent_id = ?
        WHERE id = ? AND company_id = ? AND deleted_at IS NULL
    ");
    $stmt->execute([
        $emp_id,
        $property_id,
        $company_id
    ]);

    // ── Notification ──
    if ($action === 'assign') {
        createNotification(
            $company_id,
            'agent',
            'Property Assigned',
            "You have assigned yourself to property ID #{$property_id}.",
            $user_id, 
            $property_id,
            'unit'
        );
    }

    ok(['message' => 'Agent assignment updated successfully']);

} catch (Exception $e) {
    error_log('[ASSIGN AGENT ERROR] ' . $e->getMessage());
    fail('Failed to assign agent: ' . $e->getMessage(), 500);
}
