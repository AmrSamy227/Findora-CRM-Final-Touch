<?php

function generateToken(): string {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $token = bin2hex(random_bytes(32));
    $_SESSION['csrf_token'] = $token;
    return $token;
}

function validateToken(?string $token = null): void {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if ($token === null) {
        $headers = array_change_key_case(getallheaders(), CASE_UPPER);
        $token = $_POST['_token']
              ?? $headers['X-CSRF-TOKEN']
              ?? $_SERVER['HTTP_X_CSRF_TOKEN']
              ?? null;
    }

    $stored = $_SESSION['csrf_token'] ?? null;

    if (
        $token === null
        || $stored === null
        || !hash_equals($stored, $token)
    ) {
        require_once __DIR__ . '/response.php';
        fail('CSRF token mismatch. Request rejected.', 403);
    }
}

function getToken(): string {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        return generateToken();
    }
    return $_SESSION['csrf_token'];
}
