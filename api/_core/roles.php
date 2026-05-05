<?php
// ============================================================
//  _core/roles.php  — Role Enforcement
//  Mirrors ROLE_PERMISSIONS from auth-utils.js — server-side.
//  NEVER rely on FE role-hiding alone. Every endpoint calls this.
// ============================================================

require_once __DIR__ . '/response.php';

/**
 * Abort with 403 unless $currentUser['role'] is in $allowed.
 *
 * Usage:
 *   requireRole(['admin']);              // admin only
 *   requireRole(['admin', 'hr']);        // admin + HR
 *   requireRole(['admin', 'hr', 'agent']); // all roles
 *
 * @param string[] $allowed  Subset of ['admin','hr','agent']
 */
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


