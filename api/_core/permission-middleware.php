<?php

require_once __DIR__ . '/response.php';

/**
 * Role-based access control
 */
function requireRole(array $allowed): void {
    global $currentUser;

    if (!$currentUser) {
        fail('Unauthorized', 401);
    }

    if (!in_array($currentUser['role'], $allowed, true)) {
        fail('Forbidden: insufficient permissions', 403);
    }
}