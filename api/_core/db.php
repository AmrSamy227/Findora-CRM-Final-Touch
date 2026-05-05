<?php
// ============================================================
//  _core/db.php  — PDO Singleton Connection
//  Rule: PDO prepared statements for ALL queries.
//        Zero string interpolation in SQL. Ever.
// ============================================================

require_once __DIR__ . '/../../config.php';

function getDB(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST, DB_NAME, DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,   // real prepared statements
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Never expose DB details to the client
            error_log('DB connection failed: ' . $e->getMessage());
            http_response_code(503);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Database unavailable. Please try again later.',
                'data'    => null,
                'errors'  => [],
            ]);
            exit;
        }
    }

    return $pdo;
}
