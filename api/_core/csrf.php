<?php
// ============================================================
//  _core/csrf.php  — CSRF Token Protection
//  All POST / PUT / PATCH / DELETE endpoints call validateToken()
// ============================================================

/**
 * Generate a fresh CSRF token and store it in the session.
 * Returns the token so it can be embedded in forms / meta tags.
 */
function generateToken(): string {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $token = bin2hex(random_bytes(32));
    $_SESSION['csrf_token'] = $token;
    return $token;
}

/**
 * Validate the CSRF token from the request.
 * Reads from $_POST['_token'] OR the X-CSRF-Token header (for fetch() calls).
 * Terminates with 403 on mismatch.
 */
function validateToken(?string $token = null): void {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    // Accept token from argument, POST body, or request header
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

/**
 * Get the current CSRF token (generates one if missing).
 */
function getToken(): string {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        return generateToken();
    }
    return $_SESSION['csrf_token'];
}
