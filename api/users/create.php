<?php
// ============================================================
//  Create User (FIXED MULTI-TENANT SAFE)
// ============================================================

require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/tenant.php';
require_once __DIR__ . '/../_core/roles.php';
require_once __DIR__ . '/../_core/csrf.php';
require_once __DIR__ . '/../_core/notifications.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Method not allowed.', 405);
}

// Admin or HR only
requireRole(['admin', 'hr']);
validateToken();

try {
    $db = getDB();
    $company_id = requireCompany();

    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        fail('Invalid JSON input', 400);
    }

    $name = trim($input['name'] ?? '');
    $email = trim($input['email'] ?? '');
    $password = $input['password'] ?? '';
    $role = $input['role'] ?? 'agent';
    $phone = trim($input['phone'] ?? '');
    $job_title = trim($input['job_title'] ?? '');
    $team = trim($input['team'] ?? '');
    $status = trim($input['status'] ?? 'Active');
    $commission_rate = (float)($input['commission_rate'] ?? 3.00);

    if ($name === '' || $email === '' || $password === '') {
        fail('Name, email and password are required', 422);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fail('Invalid email format', 422);
    }

    if (strlen($password) < 8) {
        fail('Password must be at least 8 characters', 422);
    }

    $allowedRoles = ['admin', 'hr', 'agent'];
    if (!in_array($role, $allowedRoles)) {
        fail('Invalid role', 422);
    }

    // HR can only create agents/hr, not admins (safety)
    if ($_SESSION['role'] === 'hr' && $role === 'admin') {
        fail('HR cannot create admin accounts', 403);
    }

    // ✅ CHECK EMAIL PER COMPANY
    $checkEmail = $db->prepare("
        SELECT id FROM users 
        WHERE email = ? AND company_id = ?
        LIMIT 1
    ");
    $checkEmail->execute([$email, $company_id]);

    if ($checkEmail->fetch()) {
        fail('Email already exists in this company', 422);
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    // Insert user
    $stmt = $db->prepare("
        INSERT INTO users (
            company_id,
            name,
            email,
            phone,
            password_hash,
            role,
            job_title,
            team,
            status,
            commission_rate,
            is_active,
            created_at,
            updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())
    ");

    $stmt->execute([
        $company_id,
        $name,
        $email,
        $phone ?: null,
        $passwordHash,
        $role,
        $job_title ?: null,
        $team ?: null,
        $status ?: 'Active',
        $commission_rate
    ]);

    $newUserId = (int)$db->lastInsertId();

    // ── Notification ──
    createNotification(
        $company_id,
        'agent',
        'New Team Member',
        "{$name} has joined as a " . ($job_title ?: strtoupper($role)) . ".",
        null,
        $newUserId,
        'user'
    );

    ok([
        'id' => $newUserId,
        'name' => $name,
        'email' => $email,
        'role' => $role,
        'job_title' => $job_title,
        'team' => $team,
        'status' => $status
    ], 'User created successfully.');

} catch (Exception $e) {
    error_log($e->getMessage());
    fail('Server error', 500);
}