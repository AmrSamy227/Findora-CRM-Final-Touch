<?php
// ============================================================
//  _core/response.php  — SAFE JSON RESPONSE
// ============================================================

require_once __DIR__ . '/../../config.php';

function sendResponse(
    bool   $success,
    mixed  $data    = null,
    string $message = '',
    int    $code    = 200,
    array  $errors  = []
): never {
    if (ob_get_length()) ob_clean();

    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');

    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin === ALLOWED_ORIGIN) {
        header('Access-Control-Allow-Origin: ' . ALLOWED_ORIGIN);
        header('Access-Control-Allow-Credentials: true');
    }

    http_response_code($code);
    echo json_encode([
        'success' => $success,
        'data'    => $data,
        'message' => $message,
        'errors'  => $errors,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function ok(mixed $data = null, string $message = 'OK', int $code = 200): never {
    sendResponse(true, $data, $message, $code);
}

function fail(string $message, int $code = 400, array $errors = []): never {
    sendResponse(false, null, $message, $code, $errors);
}