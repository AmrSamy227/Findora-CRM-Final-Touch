<?php
// ============================================================
//  _core/auth-check.php  — Session Guard
// ============================================================

require_once __DIR__ . '/response.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['user_id'])) {
    if (!empty($_COOKIE['remember_token'])) {
        _tryRememberMe();
    }
    if (empty($_SESSION['user_id'])) {
        fail('Unauthenticated. Please log in.', 401);
    }
}

$currentUser = [
    'id'         => (int) $_SESSION['user_id'],
    'company_id' => (int) $_SESSION['company_id'],
    'role'       => $_SESSION['role']  ?? 'agent',
    'name'       => $_SESSION['name']  ?? '',
    'email'      => $_SESSION['email'] ?? '',
];

if (empty($currentUser['company_id'])) {
    fail('Session error: company_id missing. Please log in again.', 401);
}

function _tryRememberMe(): void {
    require_once __DIR__ . '/db.php';

    $rawToken = $_COOKIE['remember_token'];
    $hash     = hash('sha256', $rawToken);
    $db       = getDB();

    // FIX: was corrupted with markdown link syntax [u.name](http://...) etc.
    $stmt = $db->prepare(
        'SELECT rt.user_id, u.name, u.email, u.role, u.is_active, u.company_id
           FROM remember_tokens rt
           JOIN users u ON u.id = rt.user_id
          WHERE rt.token_hash = ?
            AND rt.expires_at > NOW()
          LIMIT 1'
    );
    $stmt->execute([$hash]);
    $row = $stmt->fetch();

    if (!$row || !$row['is_active']) {
        setcookie('remember_token', '', time() - 3600, '/', '', true, true);
        return;
    }

    session_regenerate_id(true);
    $_SESSION['user_id']    = $row['user_id'];
    $_SESSION['company_id'] = $row['company_id'];
    $_SESSION['role']       = $row['role'];
    $_SESSION['name']       = $row['name'];
    $_SESSION['email']      = $row['email'];

    $upd = $db->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
    $upd->execute([$row['user_id']]);
}