<?php
/**
 * GET /api/team/members.php
 * 
 * Get all team members (users) for the current company
 * Security: Must use session company_id only
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    fail('Method not allowed', 405);
    exit;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// ============================================================
// AUTH CHECK
// ============================================================
if (!isset($_SESSION['user_id']) || !isset($_SESSION['company_id'])) {
    fail('Unauthorized', 401);
    exit;
}

$company_id = (int)$_SESSION['company_id'];

try {
    $db = getDB();

    // ============================================================
    // FETCH ALL USERS FOR THIS COMPANY
    // ============================================================
    $stmt = $db->prepare("
        SELECT 
            u.id,
            u.name,
            u.email,
            u.phone,
            u.role,
            u.is_active,
            u.status,
            u.created_at,
            u.created_by,
            up.agent_type,
            up.commission_rate,
            up.department
        FROM users u
        LEFT JOIN user_profiles up ON u.id = up.user_id
        WHERE u.company_id = ?
        ORDER BY u.role ASC, u.name ASC
    ");

    $stmt->execute([$company_id]);
    $members = $stmt->fetchAll();

    // ============================================================
    // COUNT BY ROLE
    // ============================================================
    $counts = [
        'total' => count($members),
        'admin' => 0,
        'hr' => 0,
        'agent' => 0,
        'active' => 0,
        'inactive' => 0
    ];

    foreach ($members as $member) {
        $counts[$member['role']]++;
        if ($member['is_active']) {
            $counts['active']++;
        } else {
            $counts['inactive']++;
        }
    }

    // ============================================================
    // RESPONSE
    // ============================================================
    ok([
        'members' => $members,
        'counts' => $counts
    ]);

} catch (Exception $e) {
    error_log('[TEAM LIST ERROR] ' . $e->getMessage());
    fail('Failed to fetch team members: ' . $e->getMessage(), 500);
}
