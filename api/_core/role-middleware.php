<?php

require_once __DIR__ . '/response.php';

const ROLE_HIERARCHY = [
    'admin' => 3,
    'hr'    => 2,
    'agent' => 1,
];

function requireRole(array $allowedRoles): void {
    global $currentUser;

    if (!$currentUser || empty($currentUser['role'])) {
        fail('Unauthorized', 401);
    }

    $userRole = $currentUser['role'];

    if (in_array($userRole, $allowedRoles, true)) {
        return;
    }

    $userLevel = ROLE_HIERARCHY[$userRole] ?? 0;

    foreach ($allowedRoles as $role) {
        $requiredLevel = ROLE_HIERARCHY[$role] ?? 0;

        if ($userLevel >= $requiredLevel) {
            return;
        }
    }

    fail(
        'Access denied. Required role: ' . implode(' or ', $allowedRoles),
        403
    );
}