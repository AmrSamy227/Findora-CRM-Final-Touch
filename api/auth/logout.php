<?php
// ============================================================
//  POST /api/auth/logout.php
//  Destroys session, deletes remember_me cookie + DB token.
// ============================================================

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/csrf.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Method not allowed.', 405);
}

validateToken();

// ── Remove remember_me DB token if cookie exists ─────────────
if (!empty($_COOKIE['remember_token']) && !empty($_SESSION['user_id'])) {
    $db   = getDB();
    $hash = hash('sha256', $_COOKIE['remember_token']);
    $db->prepare('DELETE FROM remember_tokens WHERE token_hash = ?')->execute([$hash]);
}

// ── Expire the cookie ─────────────────────────────────────────
setcookie('remember_token', '', [
    'expires'  => time() - 3600,
    'path'     => '/',
    'secure'   => true,
    'httponly' => true,
    'samesite' => 'Strict',
]);

// ── Destroy session ───────────────────────────────────────────
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), '',
        [
            'expires'  => time() - 42000,
            'path'     => $params['path'],
            'domain'   => $params['domain'],
            'secure'   => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => 'Strict',
        ]
    );
}
session_destroy();

ok(null, 'Logged out successfully.');
