<?php

require_once __DIR__ . '/db.php';

/**
 * Get current company ID from session
 */
function currentCompanyId() {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    return $_SESSION['company_id'] ?? null;
}

/**
 * Get current user ID
 */
function currentUserId() {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    return $_SESSION['user_id'] ?? null;
}

/**
 * Force company filter (CRITICAL)
 */
function requireCompany() {
    $company_id = currentCompanyId();

    if (!$company_id) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Unauthorized tenant access',
            'data' => null
        ]);
        exit;
    }

    return $company_id;
}