<?php
/**
 * GET /api/reports/get_stats.php
 * Financial Reports Statistics (Multi-Tenant)
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/roles.php';
require_once __DIR__ . '/../_core/tenant.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    fail('Method not allowed.', 405);
}

// Admin or HR only
requireRole(['admin', 'hr']);

try {
    $db = getDB();
    $company_id = requireCompany();

    $project_id = isset($_GET['project_id']) && $_GET['project_id'] !== 'all' ? (int)$_GET['project_id'] : null;
    $days = isset($_GET['days']) && $_GET['days'] !== 'all' ? (int)$_GET['days'] : null;

    $dateFilter = "";
    if ($days) {
        $dateFilter = " AND d.closed_at >= DATE_SUB(NOW(), INTERVAL $days DAY)";
        // For units, we use updated_at or similar if needed, but usually reports focus on closed deals for revenue
    }

    // 1. Projects List (for Scope Selector)
    $projectsQuery = $db->prepare("SELECT id, name FROM projects WHERE company_id = ? ORDER BY name ASC");
    $projectsQuery->execute([$company_id]);
    $projects_list = $projectsQuery->fetchAll(PDO::FETCH_ASSOC);

    // 2. Metrics & Project Summary
    $summarySql = "
        SELECT 
            p.id, p.name, p.location,
            (SELECT COUNT(*) FROM units u WHERE u.project_id = p.id) as total_units,
            (SELECT COUNT(*) FROM units u WHERE u.project_id = p.id AND u.status = 'sold') as sold_units,
            (SELECT COUNT(*) FROM units u WHERE u.project_id = p.id AND u.status = 'reserved') as pending_units,
            (SELECT COUNT(*) FROM units u WHERE u.project_id = p.id AND u.status = 'available') as available_units,
            (SELECT SUM(d.deal_value) FROM deals d WHERE d.property_id IN (SELECT u.id FROM units u WHERE u.project_id = p.id) AND d.status = 'closed' $dateFilter) as revenue
        FROM projects p
        WHERE p.company_id = ?
    ";
    
    if ($project_id) {
        $summarySql .= " AND p.id = $project_id";
    }

    $summaryQuery = $db->prepare($summarySql);
    $summaryQuery->execute([$company_id]);
    $project_summary = $summaryQuery->fetchAll(PDO::FETCH_ASSOC);

    // Calculate Global Metrics
    $metrics = [
        'totalProjects' => count($projects_list),
        'totalUnits' => 0,
        'unitsSold' => 0,
        'unitsAvailable' => 0,
        'unitsPending' => 0,
        'totalRevenue' => 0
    ];

    foreach ($project_summary as &$p) {
        $metrics['totalUnits'] += (int)$p['total_units'];
        $metrics['unitsSold'] += (int)$p['sold_units'];
        $metrics['unitsPending'] += (int)$p['pending_units'];
        $metrics['unitsAvailable'] += (int)$p['available_units'];
        $metrics['totalRevenue'] += (float)($p['revenue'] ?? 0);
        
        $p['revenue'] = (float)($p['revenue'] ?? 0);
    }

    // 3. Agent Performance
    $agentSql = "
        SELECT 
            u.id, u.name, u.status, u.role, u.commission_rate,
            COUNT(d.id) as deals_closed,
            SUM(d.deal_value) as total_revenue
        FROM users u
        LEFT JOIN deals d ON d.agent_id = u.id AND d.status = 'closed' $dateFilter
        WHERE u.company_id = ? AND u.role = 'agent'
        GROUP BY u.id
        ORDER BY deals_closed DESC
    ";
    $agentQuery = $db->prepare($agentSql);
    $agentQuery->execute([$company_id]);
    $agents = $agentQuery->fetchAll(PDO::FETCH_ASSOC);

    // 4. Units Breakdown
    $unitsSql = "
        SELECT 
            p.name as project_name,
            u.name as unit_name,
            u.type,
            u.price,
            u.status,
            u.payment_plan as payment
        FROM units u
        JOIN projects p ON p.id = u.project_id
        WHERE p.company_id = ?
    ";
    if ($project_id) {
        $unitsSql .= " AND p.id = $project_id";
    }
    $unitsSql .= " ORDER BY p.name ASC, u.name ASC LIMIT 100"; // Limit for performance

    $unitsQuery = $db->prepare($unitsSql);
    $unitsQuery->execute([$company_id]);
    $units = $unitsQuery->fetchAll(PDO::FETCH_ASSOC);

    ok([
        'metrics' => $metrics,
        'projects_list' => $projects_list,
        'project_summary' => $project_summary,
        'agents' => $agents,
        'units' => $units
    ]);

} catch (Exception $e) {
    error_log('Reports Stats error: ' . $e->getMessage());
    fail('Server error: ' . $e->getMessage(), 500);
}
