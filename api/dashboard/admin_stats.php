<?php
/**
 * GET /api/dashboard/admin_stats.php
 * Comprehensive Admin Dashboard Stats (Multi-Tenant)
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

// Admin only
requireRole(['admin']);

try {
    $db = getDB();
    $company_id = requireCompany();

    $kpis = [
        'projects' => 0,
        'units' => 0,
        'sold' => 0,
        'available' => 0,
        'pending' => 0
    ];

    // 1. KPI Stats
    $totalProjects = $db->prepare("SELECT COUNT(*) FROM projects WHERE company_id = ?");
    $totalProjects->execute([$company_id]);
    $kpis['projects'] = (int)$totalProjects->fetchColumn();

    $totalUnits = $db->prepare("SELECT COUNT(*) FROM units WHERE company_id = ?");
    $totalUnits->execute([$company_id]);
    $kpis['units'] = (int)$totalUnits->fetchColumn();

    $soldUnits = $db->prepare("SELECT COUNT(*) FROM units WHERE company_id = ? AND status = 'sold'");
    $soldUnits->execute([$company_id]);
    $kpis['sold'] = (int)$soldUnits->fetchColumn();

    $availableUnits = $db->prepare("SELECT COUNT(*) FROM units WHERE company_id = ? AND status = 'available'");
    $availableUnits->execute([$company_id]);
    $kpis['available'] = (int)$availableUnits->fetchColumn();

    $pendingUnits = $db->prepare("SELECT COUNT(*) FROM units WHERE company_id = ? AND status = 'reserved'");
    $pendingUnits->execute([$company_id]);
    $kpis['pending'] = (int)$pendingUnits->fetchColumn();

    // 2. Monthly Revenue Data (Last 6 Months)
    $revenueStats = [];
    for ($i = 5; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-$i months"));
        $monthName = date('M', strtotime("-$i months"));
        
        $stmt = $db->prepare("
            SELECT SUM(deal_value) as total 
            FROM deals 
            WHERE company_id = ? 
              AND status = 'closed' 
              AND DATE_FORMAT(closed_at, '%Y-%m') = ?
        ");
        $stmt->execute([$company_id, $month]);
        $val = (float)$stmt->fetchColumn();
        
        $revenueStats[] = [
            'month' => $monthName,
            'value' => $val
        ];
    }

    // 3. Top Listings (Latest 4 Units)
    $topListings = $db->prepare("
        SELECT 
            u.id, u.name, u.price, u.status, u.type, u.area_sqm, u.rooms, u.bathrooms,
            p.name as project_name, p.location,
            (SELECT image_path FROM unit_images WHERE unit_id = u.id AND is_main = 1 LIMIT 1) as main_image,
            (SELECT image_path FROM unit_images WHERE unit_id = u.id ORDER BY sort_order ASC LIMIT 1) as fallback_image
        FROM units u
        JOIN projects p ON p.id = u.project_id
        WHERE u.company_id = ? AND u.deleted_at IS NULL
        ORDER BY u.created_at DESC
        LIMIT 4
    ");
    $topListings->execute([$company_id]);
    $listingsRaw = $topListings->fetchAll(PDO::FETCH_ASSOC);

    // Map images
    $listings = array_map(function($l) {
        $l['image'] = $l['main_image'] ?? $l['fallback_image'];
        return $l;
    }, $listingsRaw);

    // 4. Recent Activities (From Notifications Table)
    $activities = $db->prepare("
        SELECT id, title, body, created_at, type
        FROM notifications
        WHERE company_id = ?
        ORDER BY created_at DESC
        LIMIT 6
    ");
    $activities->execute([$company_id]);
    $activityList = $activities->fetchAll(PDO::FETCH_ASSOC);

    // 5. Unread Notifications
    $notifs = $db->prepare("
        SELECT id, title, body, created_at, type, is_read
        FROM notifications
        WHERE company_id = ? AND is_read = 0
        ORDER BY created_at DESC
        LIMIT 5
    ");
    $notifs->execute([$company_id]);
    $notificationList = $notifs->fetchAll(PDO::FETCH_ASSOC);

    // 6. Agent Performance (Top 3)
    $performance = $db->prepare("
        SELECT u.id, u.name, u.avatar_path, u.job_title,
               COUNT(d.id) as deals_count,
               SUM(d.deal_value) as total_revenue
        FROM users u
        LEFT JOIN deals d ON d.agent_id = u.id AND d.status = 'closed'
        WHERE u.company_id = ? AND u.role = 'agent'
        GROUP BY u.id
        ORDER BY total_revenue DESC
        LIMIT 3
    ");
    $performance->execute([$company_id]);
    $topAgents = $performance->fetchAll(PDO::FETCH_ASSOC);

    ok([
        'kpis' => $kpis,
        'revenue_stats' => $revenueStats,
        'listings' => $listings,
        'activities' => $activityList,
        'notifications' => $notificationList,
        'performance' => $topAgents
    ]);

} catch (Exception $e) {
    fail('Server error: ' . $e->getMessage(), 500);
}
