<?php
/**
 * List Company Users
 * GET /api/users/list.php
 * 
 * Returns all users for the current company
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

// Admin or HR only
requireRole(['admin', 'hr']);

try {
    $db = getDB();
    $company_id = requireCompany();

    // Optional role filter
    $roleFilter = $_GET['role'] ?? null;
    $validRoles = ['admin', 'hr', 'agent'];

    $sql = "
        SELECT 
            u.id,
            u.name,
            u.email,
            u.phone,
            u.role,
            u.job_title,
            u.team,
            u.status,
            u.commission_rate,
            u.avatar_path,
            u.is_active,
            u.last_login_at,
            u.created_at,
            (SELECT COUNT(*) FROM deals d WHERE d.agent_id = u.id AND d.status = 'closed') as total_deals,
            (SELECT SUM(deal_value) FROM deals d WHERE d.agent_id = u.id AND d.status = 'closed') as total_revenue
        FROM users u
        WHERE u.company_id = ?
    ";
    $params = [$company_id];

    if ($roleFilter && in_array($roleFilter, $validRoles)) {
        $sql .= " AND u.role = ?";
        $params[] = $roleFilter;
    }

    $sql .= " ORDER BY 
        CASE u.role 
            WHEN 'admin' THEN 1 
            WHEN 'hr' THEN 2 
            WHEN 'agent' THEN 3 
        END,
        u.name ASC
    ";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Cast types
    foreach ($users as &$user) {
        $user['id'] = (int)$user['id'];
        $user['is_active'] = (bool)$user['is_active'];
        $user['total_deals'] = (int)$user['total_deals'];
        $user['total_revenue'] = (float)($user['total_revenue'] ?? 0);
    }

    ok($users, 'Users retrieved successfully.');

} catch (Exception $e) {
    error_log('Users list error: ' . $e->getMessage());
    fail('Server error', 500);
}
