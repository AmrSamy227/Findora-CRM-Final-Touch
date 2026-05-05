<?php
/**
 * GET Current Subscription
 * Returns active subscription details for authenticated company
 * GET /api/subscriptions/current.php
 * 
 * Requires: Authentication (session)
 */

require_once('../_core/auth-check.php');
require_once('../_core/response.php');
require_once('../_core/db.php');

try {
    $company_id = $_SESSION['company_id'] ?? null;

    if (!$company_id) {
        respond(false, 'No company in session', null, 401);
    }

    // Get current active subscription
    $stmt = $db->prepare('
        SELECT 
            s.id,
            s.company_id,
            s.plan_id,
            s.status,
            s.trial_ends_at,
            s.current_period_start,
            s.current_period_end,
            sp.plan_name,
            sp.max_users,
            sp.max_projects,
            sp.price,
            COUNT(DISTINCT u.id) as users_count,
            COUNT(DISTINCT p.id) as projects_count
        FROM subscriptions s
        LEFT JOIN subscription_plans sp ON s.plan_id = sp.id
        LEFT JOIN users u ON s.company_id = u.company_id AND u.deleted_at IS NULL
        LEFT JOIN projects p ON s.company_id = p.company_id AND p.deleted_at IS NULL
        WHERE s.company_id = ? AND s.status = "active"
        GROUP BY s.id
    ');
    $stmt->execute([$company_id]);
    $subscription = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$subscription) {
        respond(false, 'No active subscription found', null, 404);
    }

    // Add calculated fields
    $subscription['next_billing_date'] = $subscription['current_period_end'];
    $subscription['days_until_billing'] = ceil(
        (strtotime($subscription['current_period_end']) - time()) / 86400
    );

    // Calculate trial days remaining
    if ($subscription['trial_ends_at']) {
        $trial_end = strtotime($subscription['trial_ends_at']);
        $now = time();
        $subscription['trial_days_remaining'] = max(0, ceil(($trial_end - $now) / 86400));
    } else {
        $subscription['trial_days_remaining'] = 0;
    }

    respond(true, 'Subscription retrieved', $subscription);

} catch (Exception $e) {
    respond(false, 'Database error: ' . $e->getMessage(), null, 500);
}
