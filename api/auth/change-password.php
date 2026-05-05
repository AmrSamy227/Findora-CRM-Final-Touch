<?php
// ============================================================
//  POST /api/auth/change-password.php
//  Change password from profile (requires current password)
// ============================================================

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/csrf.php';
require_once __DIR__ . '/../_core/auth-check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Method not allowed.', 405);
}

// ── INPUT ────────────────────────────────────────────────
$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) $body = $_POST;

$currentPassword = $body['current_password'] ?? '';
$newPassword     = $body['new_password'] ?? '';
$confirmPassword = $body['confirm_password'] ?? '';

// ── VALIDATION ───────────────────────────────────────────
$errors = [];

if ($currentPassword === '') {
    $errors['current_password'] = 'Current password is required.';
}

if ($newPassword === '') {
    $errors['new_password'] = 'New password is required.';
} elseif (mb_strlen($newPassword) < 8) {
    $errors['new_password'] = 'Password must be at least 8 characters.';
} elseif (!preg_match('/[A-Z]/', $newPassword)) {
    $errors['new_password'] = 'Password must contain at least one uppercase letter.';
} elseif (!preg_match('/[0-9]/', $newPassword)) {
    $errors['new_password'] = 'Password must contain at least one number.';
}

if ($confirmPassword !== $newPassword) {
    $errors['confirm_password'] = 'Passwords do not match.';
}

if ($errors) {
    fail('Validation failed.', 422, $errors);
}

// ── DB ───────────────────────────────────────────────────
$db = getDB();

// Get current password hash
$stmt = $db->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$currentUser['id']]);
$user = $stmt->fetch();

if (!$user) {
    fail('User not found.', 404);
}

// Verify current password
if (!password_verify($currentPassword, $user['password_hash'])) {
    fail('Current password is incorrect.', 401, ['current_password' => 'Current password is incorrect.']);
}

// ── UPDATE PASSWORD ──────────────────────────────────────
$newHash = password_hash($newPassword, PASSWORD_BCRYPT);

$update = $db->prepare('UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?');
$update->execute([$newHash, $currentUser['id']]);

// ── LOG ACTION ───────────────────────────────────────────
require_once __DIR__ . '/../_core/multitenant-helpers.php';
logCompanyAction(
    $currentUser['company_id'] ?? 0,
    $currentUser['id'],
    'password_changed',
    'User changed their password',
    $db
);

ok([], 'Password changed successfully.');
