<?php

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

requireRole(['admin', 'hr']);

validateToken();

try {
    $db = getDB();
    $company_id = requireCompany();
    $current_user_id = currentUserId();
    $current_user_role = $_SESSION['role'] ?? 'agent';

    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        fail('Invalid JSON input', 400);
    }

    $userId = (int)($input['id'] ?? 0);
    if (!$userId) {
        fail('User ID is required', 422);
    }

    if ($userId === $current_user_id) {
        fail('You cannot delete your own account', 422);
    }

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

    if ($existingUser['role'] === 'admin') {
        fail('Cannot delete admin accounts', 422);
    }

    if ($current_user_role === 'hr' && $existingUser['role'] === 'hr') {

    }

    $db->beginTransaction();

    try {

        $deleteTokens = $db->prepare("DELETE FROM remember_tokens WHERE user_id = ?");
        $deleteTokens->execute([$userId]);

        $deleteUser = $db->prepare("DELETE FROM users WHERE id = ? AND company_id = ?");
        $deleteUser->execute([$userId, $company_id]);

        $db->commit();

        ok([
            'deleted_user' => [
                'id' => $userId,
                'name' => $existingUser['name']
            ]
        ], 'User deleted successfully.');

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
