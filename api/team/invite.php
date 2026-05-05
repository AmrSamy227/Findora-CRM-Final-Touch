<?php
/**
 * POST /api/team/invite.php
 * 
 * Invite a new user to the company
 * Creates a pending user with invite token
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

if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'hr') {
    fail('Permission denied', 403);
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

    $invite_email = trim($data['email'] ?? '');
    $role = trim($data['role'] ?? 'agent');
    $invite_name = trim($data['name'] ?? explode('@', $invite_email)[0]);

    // ============================================================
    // VALIDATE
    // ============================================================
    if (!filter_var($invite_email, FILTER_VALIDATE_EMAIL)) {
        fail('Invalid email', 422);
        exit;
    }

    if (!in_array($role, ['admin', 'hr', 'agent'])) {
        fail('Invalid role', 422);
        exit;
    }

    // ============================================================
    // CHECK IF EMAIL ALREADY EXISTS IN SYSTEM
    // ============================================================
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$invite_email]);

    if ($stmt->fetch()) {
        fail('User with this email already exists', 409);
        exit;
    }

    // ============================================================
    // CREATE TEMPORARY USER (status = inactive)
    // ============================================================
    $temp_password = bin2hex(random_bytes(16)); // Random temp password
    $password_hash = password_hash($temp_password, PASSWORD_BCRYPT);

    $stmt = $db->prepare("
        INSERT INTO users (
            name,
            email,
            role,
            company_id,
            password_hash,
            is_active,
            status,
            created_by,
            created_at,
            updated_at
        ) VALUES (?, ?, ?, ?, ?, 0, 'inactive', ?, NOW(), NOW())
    ");

    $stmt->execute([
        $invite_name,
        $invite_email,
        $role,
        $company_id,
        $password_hash,
        $current_user_id
    ]);

    $user_id = (int)$db->lastInsertId();

    // ============================================================
    // CREATE USER PROFILE
    // ============================================================
    $stmt = $db->prepare("
        INSERT INTO user_profiles (
            user_id,
            company_id,
            commission_rate,
            created_at,
            updated_at
        ) VALUES (?, ?, 2.50, NOW(), NOW())
    ");

    $stmt->execute([$user_id, $company_id]);

    // ============================================================
    // CREATE INVITE TOKEN
    // ============================================================
    $token = bin2hex(random_bytes(32));
    $expires_at = date('Y-m-d H:i:s', strtotime('+7 days'));

    $stmt = $db->prepare("
        INSERT INTO user_invites (
            user_id,
            company_id,
            token,
            status,
            expires_at,
            sent_at,
            created_at
        ) VALUES (?, ?, ?, 'pending', ?, NOW(), NOW())
    ");

    $stmt->execute([$user_id, $company_id, $token, $expires_at]);

    // ============================================================
    // TODO: SEND EMAIL WITH INVITE LINK
    // For now, just return the token
    // ============================================================

    $invite_link = APP_URL . "/set-password.html?token=" . $token;

    // ============================================================
    // RESPONSE
    // ============================================================
    ok([
        'message' => 'User invited successfully',
        'user_id' => $user_id,
        'invite_link' => $invite_link,
        'token' => $token
    ]);

} catch (Exception $e) {
    error_log('[INVITE ERROR] ' . $e->getMessage());
    fail('Invite failed: ' . $e->getMessage(), 500);
}
