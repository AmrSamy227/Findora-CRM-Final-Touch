<?php
/**
 * Update User
 * PUT /api/users/update.php
 * 
 * Updates user account details
 * Admin only
 */

require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/tenant.php';
require_once __DIR__ . '/../_core/roles.php';
require_once __DIR__ . '/../_core/csrf.php';
require_once __DIR__ . '/../_core/notifications.php';

if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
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

    // Check if user exists and belongs to the same company
    $checkUser = $db->prepare("
        SELECT id, role, name FROM users 
        WHERE id = ? AND company_id = ?
        LIMIT 1
    ");
    $checkUser->execute([$userId, $company_id]);
    $existingUser = $checkUser->fetch();
    $oldName = $existingUser['name'] ?? '';

    if (!$existingUser) {
        fail('User not found', 404);
    }

    // Safety checks for HR
    if ($current_user_role === 'hr') {
        // HR cannot edit Admins
        if ($existingUser['role'] === 'admin') {
            fail('HR cannot edit Admin accounts', 403);
        }
        // HR cannot elevate to Admin
        if (isset($input['role']) && $input['role'] === 'admin') {
            fail('HR cannot create Admin accounts', 403);
        }
    }

    // Prevent admin from changing their own role (if they want to stay admin)
    if ($userId === $current_user_id && isset($input['role']) && $existingUser['role'] === 'admin' && $input['role'] !== 'admin') {
        fail('You cannot change your own admin role', 422);
    }

    // Validate fields
    $name = trim($input['name'] ?? '');
    $email = trim($input['email'] ?? '');
    $phone = trim($input['phone'] ?? '');
    $role = $input['role'] ?? $existingUser['role'];
    $job_title = trim($input['job_title'] ?? '');
    $team = trim($input['team'] ?? '');
    $status = trim($input['status'] ?? 'Active');
    $commission_rate = isset($input['commission_rate']) ? (float)$input['commission_rate'] : null;
    $is_active = isset($input['is_active']) ? (bool)$input['is_active'] : true;
    $password = $input['password'] ?? null;

    if (empty($name)) {
        fail('Name is required', 422);
    }

    if (strlen($name) > 100) {
        fail('Name must be less than 100 characters', 422);
    }

    if (empty($email)) {
        fail('Email is required', 422);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fail('Invalid email format', 422);
    }

    // Valid roles
    $allowedRoles = ['admin', 'hr', 'agent'];
    if (!in_array($role, $allowedRoles)) {
        fail('Invalid role', 422);
    }

    // Check email uniqueness (excluding current user)
    $checkEmail = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1");
    $checkEmail->execute([$email, $userId]);
    if ($checkEmail->fetch()) {
        fail('Email already in use', 422);
    }

    // Prevent deactivating self
    if ($userId === $current_user_id && !$is_active) {
        fail('You cannot deactivate your own account', 422);
    }

    // Build update query
    $updateFields = [
        'name = ?',
        'email = ?',
        'phone = ?',
        'role = ?',
        'job_title = ?',
        'team = ?',
        'status = ?',
        'commission_rate = ?',
        'is_active = ?',
        'updated_at = NOW()'
    ];
    $params = [
        $name, 
        $email, 
        $phone ?: null, 
        $role, 
        $job_title ?: null,
        $team ?: null,
        $status ?: 'Active',
        $commission_rate,
        $is_active ? 1 : 0
    ];

    // Update password if provided
    if ($password && strlen($password) >= 8) {
        $updateFields[] = 'password_hash = ?';
        $params[] = password_hash($password, PASSWORD_DEFAULT);
    }

    $params[] = $userId;
    $params[] = $company_id;

    $updateStmt = $db->prepare("
        UPDATE users SET 
            " . implode(', ', $updateFields) . "
        WHERE id = ? AND company_id = ?
    ");
    $updateStmt->execute($params);

    // ── Notification ──
    createNotification(
        $company_id,
        'agent',
        'Team Member Updated',
        "User '{$oldName}' profile has been updated.",
        null,
        $userId,
        'user'
    );

    ok(null, 'User updated successfully.');

} catch (Exception $e) {
    error_log('Update user error: ' . $e->getMessage());
    fail('Server error', 500);
}
