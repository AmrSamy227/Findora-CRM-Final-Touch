<?php
/**
 * Update Company Profile
 * PUT /api/company/update.php
 *
 * Updates both company and company_profiles tables
 * Admin only
 */

// Load config FIRST
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/tenant.php';
require_once __DIR__ . '/../_core/roles.php';
require_once __DIR__ . '/../_core/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
    fail('Method not allowed.', 405);
}

// Admin only
requireRole(['admin']);

// CSRF check
validateToken();

try {
    $db = getDB();
    $company_id = requireCompany();

    // Parse PUT body
    $rawInput = file_get_contents('php://input');
    $input = json_decode($rawInput, true);
    if (!$input || !is_array($input)) {
        fail('Invalid JSON input', 400);
    }

    // Validate required fields
    $name  = trim($input['name']  ?? '');
    $email = trim($input['email'] ?? '');

    if (empty($name) || empty($email)) {
        fail('Company name and email are required', 422);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fail('Invalid email format', 422);
    }

    // Check email uniqueness (excluding current company)
    $checkEmail = $db->prepare("SELECT id FROM companies WHERE email = ? AND id != ? LIMIT 1");
    $checkEmail->execute([$email, $company_id]);
    if ($checkEmail->fetch()) {
        fail('Email already in use by another company', 422);
    }

    // Begin transaction
    $db->beginTransaction();

    try {
        // Get current subscription plan
        $getPlan = $db->prepare("SELECT subscription_plan FROM companies WHERE id = ?");
        $getPlan->execute([$company_id]);
        $currentPlan = $getPlan->fetchColumn();

        $newPlan = trim($input['subscription_plan'] ?? '');
        $planToUpdate = (!empty($newPlan) && in_array($newPlan, ['basic', 'pro', 'enterprise'])) ? $newPlan : $currentPlan;

        // Update companies table
        $updateCompany = $db->prepare("
            UPDATE companies SET
                name            = ?,
                email           = ?,
                phone           = ?,
                website         = ?,
                license_number  = ?,
                tax_id          = ?,
                address         = ?,
                city            = ?,
                country         = ?,
                description     = ?,
                subscription_plan = ?,
                updated_at      = NOW()
            WHERE id = ?
        ");
        $updateCompany->execute([
            $name,
            $email,
            trim($input['phone']          ?? '') ?: null,
            trim($input['website']        ?? '') ?: null,
            trim($input['license_number'] ?? '') ?: null,
            trim($input['tax_id']         ?? '') ?: null,
            trim($input['address']        ?? '') ?: null,
            trim($input['city']           ?? '') ?: null,
            trim($input['country']        ?? '') ?: null,
            trim($input['description']    ?? '') ?: null,
            $planToUpdate,
            $company_id,
        ]);

        if ($planToUpdate !== $currentPlan) {
            // Plan changed, add new subscription record
            $plan_id = 1;
            if ($planToUpdate === 'pro') $plan_id = 2;
            if ($planToUpdate === 'enterprise') $plan_id = 3;
            
            $insertSub = $db->prepare("
                INSERT INTO subscriptions (company_id, plan_id, start_date, end_date, status, created_at)
                VALUES (?, ?, ?, ?, 'active', NOW())
            ");
            $insertSub->execute([
                $company_id,
                $plan_id,
                date('Y-m-d'),
                date('Y-m-d', strtotime('+30 days'))
            ]);
        }

        // Check if company_profiles table exists
        $profileTableExists = true;
        try {
            $tableCheck = $db->query("SHOW TABLES LIKE 'company_profiles'");
            $profileTableExists = (bool)$tableCheck->fetch();
        } catch (Exception $te) {
            $profileTableExists = false;
        }

        if ($profileTableExists) {
            // Check if profile row exists
            $checkProfile = $db->prepare("SELECT id FROM company_profiles WHERE company_id = ? LIMIT 1");
            $checkProfile->execute([$company_id]);
            $existingProfile = $checkProfile->fetch();

            $industry        = trim($input['industry']       ?? '') ?: null;
            $employees_count = (int)($input['employees_count'] ?? 0);
            $established_year = !empty($input['established_year']) ? (int)$input['established_year'] : null;
            $address         = trim($input['address']        ?? '') ?: null;
            $city            = trim($input['city']           ?? '') ?: null;
            $state_province  = trim($input['state_province'] ?? '') ?: null;
            $country         = trim($input['country']        ?? '') ?: null;
            $postal_code     = trim($input['postal_code']    ?? '') ?: null;
            $description     = trim($input['description']    ?? '') ?: null;

            if ($existingProfile) {
                $updateProfile = $db->prepare("
                    UPDATE company_profiles SET
                        industry        = ?,
                        employees_count = ?,
                        established_year = ?,
                        address         = ?,
                        city            = ?,
                        state_province  = ?,
                        country         = ?,
                        postal_code     = ?,
                        description     = ?,
                        updated_at      = NOW()
                    WHERE company_id = ?
                ");
                $updateProfile->execute([
                    $industry, $employees_count, $established_year,
                    $address, $city, $state_province, $country,
                    $postal_code, $description, $company_id,
                ]);
            } else {
                $insertProfile = $db->prepare("
                    INSERT INTO company_profiles
                        (company_id, industry, employees_count, established_year,
                         address, city, state_province, country, postal_code, description)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $insertProfile->execute([
                    $company_id, $industry, $employees_count, $established_year,
                    $address, $city, $state_province, $country,
                    $postal_code, $description,
                ]);
            }
        }

        $db->commit();

        // Update session company name if changed
        if (isset($_SESSION['company_name']) && $_SESSION['company_name'] !== $name) {
            $_SESSION['company_name'] = $name;
        }

        ok(null, 'Company profile updated successfully.');

    } catch (Exception $e) {
        $db->rollBack();
        throw $e;
    }

} catch (Exception $e) {
    error_log('Company update error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    fail('Server error', 500);
}