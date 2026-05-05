<?php
// ============================================================
//  GET /api/dashboard/stats.php
//  Admin Dashboard KPIs (Tenant Safe)
// ============================================================

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/roles.php';
require_once __DIR__ . '/../_core/tenant.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    fail('Method not allowed.', 405);
}

requireRole(['admin']);

$db = getDB();
$company_id = requireCompany();

// ── 1. Projects ─────────────────────────────
$projectCount = (int) $db->prepare("
    SELECT COUNT(*) FROM projects WHERE company_id = ?
")->execute([$company_id]) ?: 0;

// safer fetch
$projectCount = (int) $db->query("
    SELECT COUNT(*) FROM projects WHERE company_id = $company_id
")->fetchColumn();


// ── 2. Units ────────────────────────────────
$stmt = $db->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) AS available,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN status = 'sold' THEN 1 ELSE 0 END) AS sold
    FROM units
    WHERE company_id = ?
      AND deleted_at IS NULL
");

$stmt->execute([$company_id]);
$unitCounts = $stmt->fetch(PDO::FETCH_ASSOC);


// ── 3. Clients ─────────────────────────────
$stmt = $db->prepare("
    SELECT COUNT(*) FROM clients WHERE company_id = ?
");
$stmt->execute([$company_id]);
$totalClients = (int) $stmt->fetchColumn();


// ── 4. Customers ────────────────────────────
$totalCustomers = 0;
try {
    $stmt = $db->prepare("
        SELECT COUNT(*) FROM customers WHERE company_id = ?
    ");
    $stmt->execute([$company_id]);
    $totalCustomers = (int) $stmt->fetchColumn();
} catch (Exception $e) {}


// ── 5. Deals & Revenue ──────────────────────
$stmt = $db->prepare("
    SELECT
        COUNT(*) AS total_deals,
        COALESCE(SUM(deal_value),0) AS total_revenue,
        COALESCE(SUM(commission),0) AS total_commission
    FROM deals
    WHERE company_id = ?
      AND status = 'closed'
");
$stmt->execute([$company_id]);
$dealStats = $stmt->fetch(PDO::FETCH_ASSOC);


// ── 6. Agents (Users with role=agent) ───────
$stmt = $db->prepare("
    SELECT COUNT(*) FROM users
    WHERE company_id = ?
      AND is_active = 1
      AND role IN ('agent','admin','hr')
");
$stmt->execute([$company_id]);
$totalEmployees = (int) $stmt->fetchColumn();


// ── 7. Top Agents ───────────────────────────
$stmt = $db->prepare("
    SELECT
        u.id,
        u.name,
        u.avatar_path,
        u.role AS role_title,
        COUNT(d.id) AS total_deals,
        COALESCE(SUM(d.deal_value),0) AS total_revenue,
        COALESCE(SUM(d.commission),0) AS total_commission
    FROM users u
    LEFT JOIN deals d 
        ON d.agent_id = u.id 
        AND d.status = 'closed'
        AND d.company_id = ?
    WHERE u.company_id = ?
      AND u.role IN ('agent','admin')
    GROUP BY u.id
    ORDER BY total_revenue DESC
    LIMIT 3
");

$stmt->execute([$company_id, $company_id]);
$topAgents = $stmt->fetchAll();


// ── 8. Recent Activity ──────────────────────
$stmt = $db->prepare("
    SELECT
        d.id,
        d.deal_value AS amount,
        d.created_at AS deal_date,
        d.status,
        un.name AS unit_name,
        p.name AS project_name,
        ag.name AS agent_name
    FROM deals d
    JOIN units un ON un.id = d.property_id
    JOIN projects p ON p.id = un.project_id
    LEFT JOIN users ag ON ag.id = d.agent_id
    WHERE d.company_id = ?
    ORDER BY d.created_at DESC
    LIMIT 5
");

$stmt->execute([$company_id]);
$recentActivity = $stmt->fetchAll();


// ── 9. Monthly Revenue ──────────────────────
$stmt = $db->prepare("
    SELECT
        DATE_FORMAT(closed_at, '%Y-%m') AS month,
        COUNT(*) AS deals,
        COALESCE(SUM(deal_value),0) AS revenue
    FROM deals
    WHERE company_id = ?
      AND status = 'closed'
      AND closed_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY month
    ORDER BY month ASC
");

$stmt->execute([$company_id]);
$monthlyRevenue = $stmt->fetchAll();


// ── 10. Projects Overview ───────────────────
$stmt = $db->prepare("
    SELECT
        p.id,
        p.name,
        p.location,
        p.description,
        p.cover_image_path,
        p.created_at,
        p.updated_at,
        COUNT(u.id) AS units_count,
        SUM(CASE WHEN u.status = 'available' THEN 1 ELSE 0 END) AS available_count,
        SUM(CASE WHEN u.status = 'sold' THEN 1 ELSE 0 END) AS sold_count
    FROM projects p
    LEFT JOIN units u 
        ON u.project_id = p.id 
        AND u.deleted_at IS NULL
    WHERE p.company_id = ?
    GROUP BY p.id
    ORDER BY p.created_at DESC
");

$stmt->execute([$company_id]);
$projects = $stmt->fetchAll();


// ── RESPONSE ────────────────────────────────
ok([
    'total_projects'   => $projectCount,

    'total_units'      => (int)($unitCounts['total'] ?? 0),
    'available_units'  => (int)($unitCounts['available'] ?? 0),
    'pending_units'    => (int)($unitCounts['pending'] ?? 0),
    'sold_units'       => (int)($unitCounts['sold'] ?? 0),

    'total_clients'    => $totalClients,
    'total_customers'  => $totalCustomers,
    'total_employees'  => $totalEmployees,

    'total_deals'      => (int)($dealStats['total_deals'] ?? 0),
    'total_revenue'    => (float)($dealStats['total_revenue'] ?? 0),
    'total_commission' => (float)($dealStats['total_commission'] ?? 0),

    'top_agents'       => $topAgents,
    'recent_activity'  => $recentActivity,
    'monthly_revenue'  => $monthlyRevenue,
    'projects'         => $projects,
]);