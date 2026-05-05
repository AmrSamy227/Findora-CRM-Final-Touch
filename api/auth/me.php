<?php
// ============================================================
//  GET /api/auth/me.php
//  Returns the currently logged-in user.
//  Called by auth-utils.js on EVERY page load to populate window.__user.
//  Returns 401 if no active session → FE redirects to login.html
// ============================================================

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/csrf.php';
require_once __DIR__ . '/../_core/auth-check.php';   // sets $currentUser or 401s

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    fail('Method not allowed.', 405);
}

// Fetch fresh user data from DB (in case role/name changed since login)
$db   = getDB();
$stmt = $db->prepare(
    'SELECT id, name, email, role, avatar_path, is_active
       FROM users
      WHERE id = ?
      LIMIT 1'
);
$stmt->execute([$currentUser['id']]);
$user = $stmt->fetch();

if (!$user || !$user['is_active']) {
    // Account disabled — force logout
    session_destroy();
    fail('Account disabled. Please contact an administrator.', 401);
}

// Return fresh CSRF token so FE can include it in subsequent mutations
$csrfToken = getToken();

ok(
    [
        'user' => [
            'id'          => (int) $user['id'],
            'name'        => htmlspecialchars($user['name'], ENT_QUOTES),
            'email'       => htmlspecialchars($user['email'], ENT_QUOTES),
            'role'        => $user['role'],
            'avatar_path' => $user['avatar_path'],
        ],
        'csrf_token' => $csrfToken,
    ],
    'Authenticated.'
);
