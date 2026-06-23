<?php

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/csrf.php';
require_once __DIR__ . '/../_core/auth-check.php';   

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    fail('Method not allowed.', 405);
}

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

    session_destroy();
    fail('Account disabled. Please contact an administrator.', 401);
}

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
