<?php

require_once __DIR__ . '/response.php';

function requireRole(array $allowed): void {
    global $currentUser;

    if (empty($currentUser['role'])) {
        fail('Role not established. Please log in again.', 401);
    }

    if (!in_array($currentUser['role'], $allowed, true)) {
        fail(
            sprintf(
                'Access denied. Required role: %s. Your role: %s.',
                implode(' or ', $allowed),
                $currentUser['role']
            ),
            403
        );
    }
}

