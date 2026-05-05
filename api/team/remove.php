<?php
/**
 * DELETE /api/team/remove.php
 * 
 * Remove a user from the company
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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

if ($_SESSION['role'] !== 'admin') {
    fail('Permission denied (admin only)', 403);
    exit;
}

$company_id = (int)$_SESSION['company_id'];
$current_user_id = (int)$_SESSION['user_id'];

try {
    $db = getDB();

    // ============================================================
    // PARSE INPUT
    // ============================================================
    $data = json_decode(file_get_contents("php://input"), true);

    if (!$data) {
        fail('Invalid JSON', 400);
        exit;
    }

    $user_id = (int)($data['user_id'] ?? 0);

    if ($user_id <= 0) {
        fail('Invalid user ID', 422);
        exit;
    }

    // Cannot remove yourself
    if ($user_id === $current_user_id) {
        fail('Cannot remove yourself', 422);
        exit;
    }

    // ============================================================
    // VERIFY USER BELONGS TO THIS COMPANY
    // ============================================================
    $stmt = $db->prepare("SELECT id, role FROM users WHERE id = ? AND company_id = ?");
    $stmt->execute([$user_id, $company_id]);
    $user = $stmt->fetch();

    if (!$user) {
        fail('User not found', 404);
        exit;
    }

    // Cannot remove other admins
    if ($user['role'] === 'admin' && $user_id !== $current_user_id) {
        // Check if there's only one admin
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM users WHERE company_id = ? AND role = 'admin'");
        $stmt->execute([$company_id]);
        $admin_count = (int)$stmt->fetch()['count'];

        if ($admin_count <= 1) {
            fail('Cannot remove the last admin', 422);
            exit;
        }
    }

    // ============================================================
    // SOFT DELETE: SET INACTIVE
    // ============================================================
    $stmt = $db->prepare("UPDATE users SET is_active = 0, status = 'inactive', updated_at = NOW() WHERE id = ?");
    $stmt->execute([$user_id]);

    // ============================================================
    // RESPONSE
    // ============================================================
    ok([
        'message' => 'User removed successfully'
    ]);

} catch (Exception $e) {
    error_log('[REMOVE USER ERROR] ' . $e->getMessage());
    fail('Failed to remove user: ' . $e->getMessage(), 500);
}
