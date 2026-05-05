<?php
// ============================================================
//  POST /api/users/toggle-status.php
//  Toggle user active/inactive status (Admin/HR only)
// ============================================================

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/roles.php';
require_once __DIR__ . '/../_core/multitenant-helpers.php';
require_once __DIR__ . '/../_core/tenant-middleware.php';
requireAuth();
require_once __DIR__ . '/../_core/role-middleware.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Method not allowed.', 405);
}

// Only admin and hr can toggle user status
requireRole(['admin', 'hr']);

// ── INPUT ────────────────────────────────────────────────
$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) $body = $_POST;

$userId = (int)($body['user_id'] ?? 0);

if ($userId <= 0) {
    fail('User ID is required.', 422);
}

// ── DB ───────────────────────────────────────────────────
$db = getDB();

// Get user and verify ownership
$stmt = $db->prepare('SELECT id, name, role, is_active, company_id FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    fail('User not found.', 404);
}

// Verify same company
if ($user['company_id'] != $currentUser['company_id']) {
    fail('Access denied.', 403);
}

// Prevent self-deactivation
if ($user['id'] == $currentUser['id']) {
    fail('You cannot change your own status.', 403);
}

// HR can only manage agents
if ($currentUser['role'] === 'hr' && $user['role'] !== 'agent') {
    fail('You can only manage agent users.', 403);
}

// Admin cannot deactivate other admins (optional rule)
// if ($currentUser['role'] === 'admin' && $user['role'] === 'admin') {
//     fail('Cannot change admin status.', 403);
// }

// ── TOGGLE STATUS ────────────────────────────────────────
$newStatus = $user['is_active'] ? 0 : 1;

$update = $db->prepare('UPDATE users SET is_active = ?, updated_at = NOW() WHERE id = ?');
$update->execute([$newStatus, $userId]);

// ── LOG ACTION ───────────────────────────────────────────
$action = $newStatus ? 'user_activated' : 'user_deactivated';
logCompanyAction(
    $currentUser['company_id'],
    $currentUser['id'],
    $action,
    ($newStatus ? 'Activated' : 'Deactivated') . " user: {$user['name']}",
    $db
);

ok([
    'user_id' => $userId,
    'is_active' => (bool)$newStatus,
], 'User status updated successfully.');
