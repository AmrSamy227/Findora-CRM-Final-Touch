<?php
/**
 * GET Company Activity Log
 * GET /api/company/activity.php
 */

require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/tenant.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    fail('Method not allowed.', 405);
}

try {

    $db = getDB();
    $company_id = requireCompany();

    $limit  = max(1, min(100, (int)($_GET['limit'] ?? 10)));
    $offset = max(0, (int)($_GET['offset'] ?? 0));

    // Check if audit_logs exists safely
    $tableCheck = $db->query("SHOW TABLES LIKE 'audit_logs'")->rowCount();

    if (!$tableCheck) {
        ok([], 'No activity found (audit log not enabled).');
    }

    $stmt = $db->prepare("
        SELECT 
            id,
            company_id,
            user_id,
            action,
            details,
            created_at
        FROM audit_logs
        WHERE company_id = ?
        ORDER BY created_at DESC
        LIMIT ? OFFSET ?
    ");

    $stmt->bindValue(1, $company_id, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->bindValue(3, $offset, PDO::PARAM_INT);
    $stmt->execute();

    $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $map = [
        'project_created' => 'Project created',
        'project_updated' => 'Project updated',
        'project_deleted' => 'Project deleted',
        'unit_created'    => 'Unit created',
        'unit_updated'    => 'Unit updated',
        'unit_deleted'    => 'Unit deleted',
        'client_created'  => 'Client created',
        'deal_created'    => 'Deal created',
        'user_invited'    => 'Team member invited',
        'user_updated'    => 'User updated',
        'subscription_changed' => 'Subscription updated'
    ];

    foreach ($activities as &$activity) {
        $activity['description'] =
            $map[$activity['action']]
            ?? ucwords(str_replace('_', ' ', $activity['action']));
    }

    ok($activities, 'Activity retrieved successfully.');

} catch (Exception $e) {
    error_log('Activity log error: ' . $e->getMessage());
    fail('Server error', 500);
}