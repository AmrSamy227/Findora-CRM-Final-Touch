<?php
// ============================================================
//  ROLE MIDDLEWARE (FINDORA SaaS RBAC)
//  Must run AFTER requireAuth()
// ============================================================

require_once __DIR__ . '/response.php';

/**
 * Role hierarchy (for future scaling)
 */
const ROLE_HIERARCHY = [
    'admin' => 3,
    'hr'    => 2,
    'agent' => 1,
];

/**
 * STRICT ROLE CHECK
 *
 * @param array $allowedRoles
 * @return void
 */
function requireRole(array $allowedRoles): void {
    global $currentUser;

    if (!$currentUser || empty($currentUser['role'])) {
        fail('Unauthorized', 401);
    }

    $userRole = $currentUser['role'];

    // ─────────────────────────────────────────
    // 1. DIRECT MATCH CHECK
    // ─────────────────────────────────────────
    if (in_array($userRole, $allowedRoles, true)) {
        return;
    }

    // ─────────────────────────────────────────
    // 2. HIERARCHY CHECK (OPTIONAL POWER MODEL)
    // Example: admin > hr > agent
    // ─────────────────────────────────────────
    $userLevel = ROLE_HIERARCHY[$userRole] ?? 0;

    foreach ($allowedRoles as $role) {
        $requiredLevel = ROLE_HIERARCHY[$role] ?? 0;

        if ($userLevel >= $requiredLevel) {
            return;
        }
    }

    // ─────────────────────────────────────────
    // 3. DENY ACCESS
    // ─────────────────────────────────────────
    fail(
        'Access denied. Required role: ' . implode(' or ', $allowedRoles),
        403
    );
}