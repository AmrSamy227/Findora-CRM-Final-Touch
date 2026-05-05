<?php
// ============================================================
//  GET /api/dashboard/saas-stats.php
//  SaaS Dashboard Statistics (Company-level metrics ONLY)
//  Does NOT mix CRM data (projects, units, deals)
//  Shows: Subscription, Users, Activity, Billing
// ============================================================

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/roles.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    fail('Method not allowed.', 405);
}

// Only Admin and HR can view SaaS dashboard
requireRole(['admin', 'hr']);

$db = getDB();
$company_id = $currentUser['company_id'];

// ── 1. SUBSCRIPTION STATUS ──────────────────────────────
$subscriptionStmt = $db->prepare("
    SELECT 
        subscription_plan,
        subscription_status,
        subscription_start,
        subscription_end
    FROM companies
    WHERE id = ?
    LIMIT 1
");
$subscriptionStmt->execute([$company_id]);
$subscription = $subscriptionStmt->fetch();

// ── 2. USER STATISTICS ──────────────────────────────────
$userStatsStmt = $db->prepare("
    SELECT 
        COUNT(*) as total_users,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_users,
        SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive_users,
        SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admin_count,
        SUM(CASE WHEN role = 'hr' THEN 1 ELSE 0 END) as hr_count,
        SUM(CASE WHEN role = 'agent' THEN 1 ELSE 0 END) as agent_count
    FROM users
    WHERE company_id = ?
");
$userStatsStmt->execute([$company_id]);
$userStats = $userStatsStmt->fetch();

// ── 3. ACTIVITY LOG (SaaS ACTIONS ONLY) ─────────────────
$activityStmt = $db->prepare("
    SELECT
        id,
        user_id,
        action,
        description,
        created_at
    FROM activity_logs
    WHERE company_id = ?
    ORDER BY created_at DESC
    LIMIT 10
");
$activityStmt->execute([$company_id]);
$activityLog = $activityStmt->fetchAll();

// ── 4. RECENT USER MANAGEMENT ACTIONS ───────────────────
$userActionsStmt = $db->prepare("
    SELECT
        u.id,
        u.name,
        u.email,
        u.role,
        u.status,
        u.last_login_at,
        u.created_at
    FROM users
    WHERE company_id = ?
    ORDER BY u.last_login_at DESC
    LIMIT 10
");
$userActionsStmt->execute([$company_id]);
$recentUsers = $userActionsStmt->fetchAll();

// ── 5. LOGIN EVENTS (AUDIT TRAIL) ───────────────────────
$loginStmt = $db->prepare("
    SELECT
        id,
        ip_address,
        email,
        success,
        attempted_at
    FROM login_attempts
    WHERE email IN (
        SELECT email FROM users WHERE company_id = ?
    )
    ORDER BY attempted_at DESC
    LIMIT 15
");
$loginStmt->execute([$company_id]);
$loginEvents = $loginStmt->fetchAll();

// ── 6. SUBSCRIPTION STATUS CHECK ────────────────────────
$isSubscriptionExpired = false;
if ($subscription && $subscription['subscription_end']) {
    $endDate = strtotime($subscription['subscription_end']);
    $isSubscriptionExpired = $endDate < time();
}

// ── RESPONSE ────────────────────────────────────────────
ok([
    'subscription' => $subscription ? [
        'plan'          => $subscription['subscription_plan'],
        'status'        => $subscription['subscription_status'],
        'start_date'    => $subscription['subscription_start'],
        'end_date'      => $subscription['subscription_end'],
        'is_expired'    => $isSubscriptionExpired,
        'days_remaining' => $subscription['subscription_end'] ? 
            (int) ((strtotime($subscription['subscription_end']) - time()) / 86400) : null,
    ] : null,

    'users' => [
        'total_employees'    => (int) ($userStats['total_users'] ?? 0),
        'active_users'       => (int) ($userStats['active_users'] ?? 0),
        'inactive_users'     => (int) ($userStats['inactive_users'] ?? 0),
        'breakdown' => [
            'admins' => (int) ($userStats['admin_count'] ?? 0),
            'hr'     => (int) ($userStats['hr_count'] ?? 0),
            'agents' => (int) ($userStats['agent_count'] ?? 0),
        ]
    ],

    'activity_log' => array_map(function($log) {
        return [
            'id'          => (int) $log['id'],
            'action'      => $log['action'],
            'description' => $log['description'],
            'created_at'  => $log['created_at']
        ];
    }, $activityLog),

    'recent_users' => array_map(function($user) {
        return [
            'id'            => (int) $user['id'],
            'name'          => htmlspecialchars($user['name'], ENT_QUOTES),
            'email'         => htmlspecialchars($user['email'], ENT_QUOTES),
            'role'          => $user['role'],
            'status'        => $user['status'],
            'last_login_at' => $user['last_login_at'],
            'created_at'    => $user['created_at']
        ];
    }, $recentUsers),

    'login_events' => array_map(function($event) {
        return [
            'id'            => (int) $event['id'],
            'email'         => htmlspecialchars($event['email'], ENT_QUOTES),
            'success'       => (bool) $event['success'],
            'ip_address'    => $event['ip_address'],
            'attempted_at'  => $event['attempted_at']
        ];
    }, $loginEvents),
], 'SaaS dashboard statistics retrieved successfully.');
