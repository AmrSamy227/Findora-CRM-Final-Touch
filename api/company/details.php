<?php
/**
 * GET Company Details
 * GET /api/company/details.php
 */

require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/tenant.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    fail('Method not allowed.', 405);
}

try {

    $db = getDB();
    $company_id = requireCompany();

    $stmt = $db->prepare("
        SELECT 
            id,
            name,
            email,
            phone,
            logo_path AS logo_url,
            website,
            created_at,
            updated_at
        FROM companies
        WHERE id = ?
          AND deleted_at IS NULL
        LIMIT 1
    ");

    $stmt->execute([$company_id]);
    $company = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$company) {
        fail('Company not found', 404);
    }

    ok($company, 'Company retrieved successfully.');

} catch (Exception $e) {
    error_log('Company details error: ' . $e->getMessage());
    fail('Server error', 500);
}