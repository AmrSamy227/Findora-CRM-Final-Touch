<?php
/**
 * GET Company Statistics
 * GET /api/company/stats.php
 * 
 * Returns counts of users, projects, units, deals for the company
 * Admin only
 */

require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/tenant.php';
require_once __DIR__ . '/../_core/roles.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    fail('Method not allowed.', 405);
}

// Admin only
requireRole(['admin']);

try {
    $db = getDB();
    $company_id = requireCompany();

    // Count users
    $usersStmt = $db->prepare("
        SELECT COUNT(*) as count 
        FROM users 
        WHERE company_id = ? AND is_active = 1
    ");
    $usersStmt->execute([$company_id]);
    $usersCount = (int)$usersStmt->fetch()['count'];

    // Count projects
    $projectsStmt = $db->prepare("
        SELECT COUNT(*) as count 
        FROM projects p
        INNER JOIN users u ON p.created_by = u.id
        WHERE u.company_id = ? AND p.deleted_at IS NULL
    ");
    $projectsStmt->execute([$company_id]);
    $projectsCount = (int)$projectsStmt->fetch()['count'];

    // Count units
    $unitsStmt = $db->prepare("
        SELECT COUNT(*) as count 
        FROM units un
        INNER JOIN projects p ON un.project_id = p.id
        INNER JOIN users u ON p.created_by = u.id
        WHERE u.company_id = ? AND un.deleted_at IS NULL
    ");
    $unitsStmt->execute([$company_id]);
    $unitsCount = (int)$unitsStmt->fetch()['count'];

    // Count deals
    $dealsStmt = $db->prepare("
        SELECT COUNT(*) as count 
        FROM deals d
        INNER JOIN employees e ON d.agent_id = e.id
        INNER JOIN users u ON e.user_id = u.id
        WHERE u.company_id = ? AND d.deleted_at IS NULL AND d.status = 'active'
    ");
    $dealsStmt->execute([$company_id]);
    $dealsCount = (int)$dealsStmt->fetch()['count'];

    ok([
        'users' => $usersCount,
        'projects' => $projectsCount,
        'units' => $unitsCount,
        'deals' => $dealsCount
    ], 'Stats retrieved successfully.');

} catch (Exception $e) {
    error_log('Company stats error: ' . $e->getMessage());
    fail('Server error', 500);
}
