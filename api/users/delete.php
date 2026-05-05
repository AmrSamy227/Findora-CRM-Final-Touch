<?php
/**
 * Delete User
 * DELETE /api/users/delete.php
 * 
 * Deletes a user account (soft delete by deactivating or hard delete)
 * Admin only - cannot delete admin accounts
 */

require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/tenant.php';
require_once __DIR__ . '/../_core/roles.php';
require_once __DIR__ . '/../_core/csrf.php';
require_once __DIR__ . '/../_core/notifications.php';

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    fail('Method not allowed.', 405);
}

// Admin or HR only
requireRole(['admin', 'hr']);

// CSRF check
validateToken();

try {
    $db = getDB();
    $company_id = requireCompany();
    $current_user_id = currentUserId();
    $current_user_role = $_SESSION['role'] ?? 'agent';

    // Parse input
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        fail('Invalid JSON input', 400);
    }

    // Get user ID
    $userId = (int)($input['id'] ?? 0);
    if (!$userId) {
        fail('User ID is required', 422);
    }

    // Prevent self-deletion
    if ($userId === $current_user_id) {
        fail('You cannot delete your own account', 422);
    }

    // Check if user exists and belongs to the same company
    $checkUser = $db->prepare("
        SELECT id, role, name FROM users 
        WHERE id = ? AND company_id = ?
        LIMIT 1
    ");
    $checkUser->execute([$userId, $company_id]);
    $existingUser = $checkUser->fetch();

    if (!$existingUser) {
        fail('User not found', 404);
    }

    // Safety checks
    if ($existingUser['role'] === 'admin') {
        fail('Cannot delete admin accounts', 422);
    }

    if ($current_user_role === 'hr' && $existingUser['role'] === 'hr') {
        // Option: allow HR to delete other HR? Usually better to restrict.
        // Let's allow HR to delete agents only for now, or just restrict admin.
    }

    // Begin transaction
    $db->beginTransaction();

    try {
        // Delete remember tokens first
        $deleteTokens = $db->prepare("DELETE FROM remember_tokens WHERE user_id = ?");
        $deleteTokens->execute([$userId]);

        // Delete user
        $deleteUser = $db->prepare("DELETE FROM users WHERE id = ? AND company_id = ?");
        $deleteUser->execute([$userId, $company_id]);

        $db->commit();

        ok([
            'deleted_user' => [
                'id' => $userId,
                'name' => $existingUser['name']
            ]
        ], 'User deleted successfully.');

        // ── Notification ──
        createNotification(
            $company_id,
            'agent',
            'Team Member Removed',
            "User '{$existingUser['name']}' has been removed from the team.",
            null,
            null,
            'user'
        );

    } catch (Exception $e) {
        $db->rollBack();
        throw $e;
    }

} catch (Exception $e) {
    error_log('Delete user error: ' . $e->getMessage());
    fail('Server error', 500);
}
