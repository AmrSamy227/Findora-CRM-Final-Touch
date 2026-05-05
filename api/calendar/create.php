<?php
/**
 * POST /api/calendar/create.php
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
$created_by = (int)$_SESSION['user_id'];

$json = file_get_contents('php://input');
$data = json_decode($json, true) ?: [];

$title = isset($data['title']) ? trim($data['title']) : '';
$description = isset($data['description']) ? trim($data['description']) : '';
$event_date = isset($data['event_date']) ? trim($data['event_date']) : '';
$event_time = isset($data['event_time']) ? trim($data['event_time']) : '';
$agent_id = isset($data['agent_id']) && $data['agent_id'] !== '' ? (int)$data['agent_id'] : $created_by;

if (!$title || !$event_date) {
    fail('Title and date are required.', 400);
    exit;
}

try {
    $db = getDB();

    // agent_id IS the user_id directly — no employees table
    $stmt = $db->prepare("
        INSERT INTO calendar_events (company_id, created_by, agent_id, title, description, event_date, event_time, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
    ");
    $stmt->execute([
        $company_id,
        $created_by,
        $agent_id,
        $title,
        $description,
        $event_date,
        $event_time
    ]);
    
    $event_id = $db->lastInsertId();

    createNotification(
        $company_id,
        'event',
        'New Calendar Event',
        "Event '$title' scheduled for $event_date.",
        $agent_id,
        $event_id,
        'event'
    );

    ok(['message' => 'Event scheduled successfully', 'event_id' => $event_id]);

} catch (Exception $e) {
    error_log('[CALENDAR CREATE ERROR] ' . $e->getMessage());
    fail('Failed to schedule event: ' . $e->getMessage(), 500);
}
