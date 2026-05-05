<?php
/**
 * GET Company Profile with Full Details
 * GET /api/company/profile.php
 *
 * Returns company info + company_profiles data
 * Admin only
 */

// Load config FIRST before anything else
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/tenant.php';
require_once __DIR__ . '/../_core/roles.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    fail('Method not allowed.', 405);
}

// Admin only
requireRole(['admin']);

try {
    $db = getDB();
    $company_id = requireCompany();

    // Get company basic info
    $stmt = $db->prepare("
        SELECT
            id,
            name,
            email,
            phone,
            website,
            license_number,
            tax_id,
            logo_path,
            is_active,
            subscription_plan,
            created_at,
            updated_at,
            address,
            city,
            country,
            description
        FROM companies
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->execute([$company_id]);
    $company = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$company) {
        fail('Company not found', 404);
    }

    // Build absolute logo URL so the frontend never has to guess the base path
    if (!empty($company['logo_path'])) {
        $company['logo_url'] = APP_URL . '/' . ltrim($company['logo_path'], '/');
    } else {
        $company['logo_url'] = null;
    }

    // Get company profile (extended info) — table may not exist on fresh installs
    $profile = null;
    try {
        $stmt2 = $db->prepare("
            SELECT
                industry,
                employees_count,
                established_year,
                address,
                city,
                state_province,
                country,
                postal_code,
                description
            FROM company_profiles
            WHERE company_id = ?
            LIMIT 1
        ");
        $stmt2->execute([$company_id]);
        $profile = $stmt2->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $profileEx) {
        error_log('company_profiles query failed: ' . $profileEx->getMessage());
        $profile = null;
    }

    // Cast types
    $company['id']        = (int)$company['id'];
    $company['is_active'] = (bool)$company['is_active'];

    if ($profile) {
        $profile['employees_count']  = (int)$profile['employees_count'];
        $profile['established_year'] = $profile['established_year'] ? (int)$profile['established_year'] : null;
    } else {
        // No company_profiles row — fall back to the fields stored directly on companies
        $profile = [
            'industry'         => null,
            'employees_count'  => 0,
            'established_year' => null,
            'address'          => $company['address']  ?? null,
            'city'             => $company['city']     ?? null,
            'state_province'   => null,
            'country'          => $company['country']  ?? null,
            'postal_code'      => null,
            'description'      => $company['description'] ?? null,
        ];
    }

    ok([
        'company' => $company,
        'profile' => $profile,
    ], 'Company profile retrieved successfully.');

} catch (Exception $e) {
    error_log('Company profile error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    fail('Server error', 500);
}