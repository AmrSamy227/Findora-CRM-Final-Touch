<?php
// ============================================================
//  TENANT + AUTH MIDDLEWARE (FINDORA SaaS CORE)
//  MUST BE INCLUDED AT TOP OF EVERY PROTECTED ENDPOINT
// ============================================================

require_once __DIR__ . '/response.php';
require_once __DIR__ . '/auth-check.php';
require_once __DIR__ . '/db.php';

/**
 * Global resolved contexts
 */
$currentUser = null;
$currentCompany = null;

/**
 * MAIN AUTH + TENANT GUARD
 */
function requireAuth(): void {
    global $currentUser, $currentCompany;

    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    // ─────────────────────────────────────────
    // 1. BASIC SESSION CHECK
    // ─────────────────────────────────────────
    if (empty($_SESSION['user_id'])) {
        fail('Unauthenticated', 401);
    }

    if (empty($_SESSION['company_id'])) {
        session_destroy();
        fail('Invalid session: missing company context', 401);
    }

    $db = getDB();

    // ─────────────────────────────────────────
    // 2. FETCH USER + COMPANY (SINGLE SOURCE OF TRUTH)
    // ─────────────────────────────────────────
    $stmt = $db->prepare("
        SELECT 
            u.id,
            u.name,
            u.email,
            u.role,
            u.status,
            u.company_id,

            c.name AS company_name,
            c.plan,
            c.subscription_status,
            c.subscription_start,
            c.subscription_end

        FROM users u
        INNER JOIN companies c ON c.id = u.company_id
        WHERE u.id = ? AND u.company_id = ?
        LIMIT 1
    ");

    $stmt->execute([
        (int) $_SESSION['user_id'],
        (int) $_SESSION['company_id']
    ]);

    $row = $stmt->fetch();

    // ─────────────────────────────────────────
    // 3. INVALID USER / TENANT
    // ─────────────────────────────────────────
    if (!$row) {
        session_destroy();
        fail('User not found or invalid tenant', 401);
    }

    // ─────────────────────────────────────────
    // 4. ACCOUNT STATUS CHECK
    // ─────────────────────────────────────────
    if ($row['status'] !== 'active') {
        session_destroy();
        fail('Account inactive', 403);
    }

    // ─────────────────────────────────────────
    // 5. SUBSCRIPTION CHECK (SAAS RULE)
    // ─────────────────────────────────────────
    if ($row['subscription_status'] === 'expired') {
        fail('Subscription expired', 403);
    }

    // ─────────────────────────────────────────
    // 6. BUILD USER CONTEXT
    // ─────────────────────────────────────────
    $currentUser = [
        'id'         => (int) $row['id'],
        'name'       => $row['name'],
        'email'      => $row['email'],
        'role'       => $row['role'],
        'status'     => $row['status'],
        'company_id' => (int) $row['company_id'],
    ];

    // ─────────────────────────────────────────
    // 7. BUILD COMPANY CONTEXT (SAAS LAYER)
    // ─────────────────────────────────────────
    $currentCompany = [
        'id'                  => (int) $row['company_id'],
        'name'                => $row['company_name'],
        'plan'                => $row['plan'],
        'subscription_status' => $row['subscription_status'],
        'subscription_start'  => $row['subscription_start'],
        'subscription_end'    => $row['subscription_end'],
    ];

    // ─────────────────────────────────────────
    // 8. FORCE TENANT SAFETY HEADER (DEBUG/SECURITY)
    // ─────────────────────────────────────────
    header('X-Tenant-ID: ' . $currentCompany['id']);
}