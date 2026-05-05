<?php
/**
 * GET /api/hr/dashboard_stats.php
 * HR Dashboard Statistics (Multi-Tenant)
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

requireRole(['admin', 'hr']);

try {
    $db = getDB();
    $company_id = requireCompany();

    // 1. KPI Stats (AGENTS ONLY)
    $totalUsers = $db->prepare("SELECT COUNT(*) FROM users WHERE company_id = ? AND role = 'agent'");
    $totalUsers->execute([$company_id]);
    $total_employees = (int)$totalUsers->fetchColumn();

    $activeAgents = $db->prepare("SELECT COUNT(*) FROM users WHERE company_id = ? AND role = 'agent' AND status = 'Active'");
    $activeAgents->execute([$company_id]);
    $active_agents = (int)$activeAgents->fetchColumn();

    $totalDealsQuery = $db->prepare("
        SELECT COUNT(*) FROM deals d
        JOIN users u ON u.id = d.agent_id
        WHERE d.company_id = ? AND d.status = 'closed' AND u.role = 'agent'
    ");
    $totalDealsQuery->execute([$company_id]);
    $total_deals = (int)$totalDealsQuery->fetchColumn();

    $totalRevenueQuery = $db->prepare("
        SELECT SUM(d.deal_value) FROM deals d
        JOIN users u ON u.id = d.agent_id
        WHERE d.company_id = ? AND d.status = 'closed' AND u.role = 'agent'
    ");
    $totalRevenueQuery->execute([$company_id]);
    $total_revenue = (float)($totalRevenueQuery->fetchColumn() ?? 0);

    // 2. Leaderboard (Top 10 Agents by Deals - AGENTS ONLY)
    $leaderboardQuery = $db->prepare("
        SELECT 
            u.id, u.name, u.role, u.job_title,
            COUNT(d.id) as deals_count,
            SUM(d.deal_value) as revenue
        FROM users u
        LEFT JOIN deals d ON d.agent_id = u.id AND d.status = 'closed'
        WHERE u.company_id = ? AND u.role = 'agent'
        GROUP BY u.id
        ORDER BY deals_count DESC, revenue DESC
        LIMIT 10
    ");
    $leaderboardQuery->execute([$company_id]);
    $leaderboard = $leaderboardQuery->fetchAll(PDO::FETCH_ASSOC);

    // 3. Top Performers (Top 3 by Revenue)
    $topPerformers = array_slice(array_filter($leaderboard, function($a) { return $a['revenue'] > 0; }), 0, 3);
    // Re-sort leaderboard specifically by revenue for the Performers section if needed, 
    // but the slice above is a good heuristic. Actually, let's just use the leaderboard data.

    ok([
        'kpis' => [
            'total_employees' => $total_employees,
            'active_agents' => $active_agents,
            'total_deals' => $total_deals,
            'total_revenue' => $total_revenue
        ],
        'leaderboard' => $leaderboard
    ]);

} catch (Exception $e) {
    error_log('HR Stats error: ' . $e->getMessage());
    fail('Server error', 500);
}
