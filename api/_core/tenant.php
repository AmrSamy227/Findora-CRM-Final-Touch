<?php

require_once __DIR__ . '/db.php';

function currentCompanyId() {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    return $_SESSION['company_id'] ?? null;
}

function currentUserId() {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    return $_SESSION['user_id'] ?? null;
}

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