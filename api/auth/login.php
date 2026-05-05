<?php
// ============================================================
//  POST /api/auth/login.php
//  Multi-Tenant Safe Login (FIXED)
// ============================================================

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/csrf.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Method not allowed.', 405);
}

// ── INPUT ────────────────────────────────────────────────
$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) $body = $_POST;

$email    = trim($body['email'] ?? '');
$password = $body['password'] ?? '';

if ($email === '' || $password === '') {
    fail('Email and password are required.', 422);
}

// ── DB ───────────────────────────────────────────────────
$db = getDB();

// ── FETCH USER + COMPANY ────────────────────────────────
$stmt = $db->prepare(
    "SELECT 
        u.id,
        u.name,
        u.email,
        u.password_hash,
        u.role,
        u.avatar_path,
        u.is_active AS user_active,
        u.company_id,
        c.name AS company_name,
        c.is_active AS company_active
     FROM users u
     INNER JOIN companies c ON c.id = u.company_id
     WHERE u.email = ?
     LIMIT 1"
);

$stmt->execute([$email]);
$user = $stmt->fetch();

// ── FIX 1: SAFE DEFAULTS (IMPORTANT) ─────────────────────
if (!$user) {
    $valid = false;
} else {
    $valid =
        (int)$user['user_active'] === 1 &&
        (int)$user['company_active'] === 1 &&
        !empty($user['password_hash']) &&
        password_verify($password, $user['password_hash']);
}

// ── LOG ATTEMPT ──────────────────────────────────────────
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

$db->prepare(
    "INSERT INTO login_attempts (ip_address, email, success)
     VALUES (?, ?, ?)"
)->execute([$ip, $email, $valid ? 1 : 0]);

// ── FAIL ─────────────────────────────────────────────────
if (!$valid) {
    fail('Invalid credentials or inactive account.', 401);
}

// ── SESSION ──────────────────────────────────────────────
session_regenerate_id(true);

$_SESSION = [
    'user_id'      => (int)$user['id'],
    'company_id'   => (int)$user['company_id'],
    'company_name' => $user['company_name'],
    'role'         => $user['role'],
    'name'         => $user['name'],
    'email'        => $user['email']
];

// ── UPDATE LAST LOGIN ────────────────────────────────────
$db->prepare(
    "UPDATE users SET last_login_at = NOW() WHERE id = ?"
)->execute([$user['id']]);

// ── REMEMBER ME ──────────────────────────────────────────
$rememberMe = !empty($body['remember_me']);

if ($rememberMe) {
    // Generate a secure random token (32 bytes = 64 hex chars)
    $token = bin2hex(random_bytes(32));
    
    // Hash it for DB storage
    $tokenHash = hash('sha256', $token);
    
    // Calculate expiration (30 days from now)
    $expiresAt = date('Y-m-d H:i:s', time() + (30 * 24 * 60 * 60));
    
    // Store hash in DB
    $db->prepare(
        "INSERT INTO remember_tokens (user_id, token_hash, expires_at) 
         VALUES (?, ?, ?)"
    )->execute([$user['id'], $tokenHash, $expiresAt]);
    
    // Set raw token in HttpOnly cookie
    setcookie('remember_token', $token, [
        'expires'  => time() + (30 * 24 * 60 * 60),
        'path'     => '/',
        'secure'   => true, // HTTPS only
        'httponly' => true, // Prevent XSS
        'samesite' => 'Strict' // Prevent CSRF
    ]);
}

// ── RESPONSE ─────────────────────────────────────────────
ok([
    'user' => [
        'id'           => (int)$user['id'],
        'name'         => $user['name'],
        'email'        => $user['email'],
        'role'         => $user['role'],
        'company_id'   => (int)$user['company_id'],
        'company_name' => $user['company_name']
    ],
    'csrf_token' => generateToken()
], 'Login successful.');