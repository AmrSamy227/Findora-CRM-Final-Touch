<?php

// ============================================================
//  GET /api/company/get.php
//  Get current logged-in company with profile & payment plan
//  Multi-Tenant Safe
// ============================================================

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();

// ── AUTH CHECK ────────────────────────────────────────────
if (!isset($_SESSION['user_id']) || !isset($_SESSION['company_id'])) {
    fail('Unauthorized', 401);
}

$companyId = (int)$_SESSION['company_id'];

// ── DB ────────────────────────────────────────────────────
$db = getDB();

// ── FETCH COMPANY ─────────────────────────────────────────
$stmt = $db->prepare(
    "SELECT 
        c.id,
        c.name,
        c.email,
        c.phone,
        c.website,
        c.logo_path AS logo_path,
        c.is_active,
        c.subscription_plan,
        c.created_at,
        c.updated_at
     FROM companies c
     WHERE c.id = ?
     LIMIT 1"
);

$stmt->execute([$companyId]);
$company = $stmt->fetch();

if (!$company) {
    fail('Company not found', 404);
}

// ── FETCH COMPANY PROFILE ─────────────────────────────────
$stmt = $db->prepare(
    "SELECT * FROM company_profiles WHERE company_id = ? LIMIT 1"
);
$stmt->execute([$companyId]);
$profile = $stmt->fetch() ?: [];

// ── FETCH PAYMENT PLAN ────────────────────────────────────
$stmt = $db->prepare(
    "SELECT * FROM payment_plans WHERE company_id = ? AND is_active = 1 LIMIT 1"
);
$stmt->execute([$companyId]);
$paymentPlan = $stmt->fetch() ?: [];

// ── PARSE JSON FEATURES ───────────────────────────────────
if (!empty($paymentPlan['features'])) {
    $paymentPlan['features'] = json_decode($paymentPlan['features'], true) ?: [];
}

// ── COUNT STATS ───────────────────────────────────────────
$stmtUsers = $db->prepare("SELECT COUNT(*) as count FROM users WHERE company_id = ?");
$stmtUsers->execute([$companyId]);
$usersCount = (int)$stmtUsers->fetch()['count'];

$stmtProjects = $db->prepare("SELECT COUNT(*) as count FROM projects WHERE company_id = ?");
$stmtProjects->execute([$companyId]);
$projectsCount = (int)$stmtProjects->fetch()['count'];

$stmtUnits = $db->prepare(
    "SELECT COUNT(*) as count FROM units u
     INNER JOIN projects p ON p.id = u.project_id
     WHERE p.company_id = ?"
);
$stmtUnits->execute([$companyId]);
$unitsCount = (int)$stmtUnits->fetch()['count'];

// ── RESPONSE ──────────────────────────────────────────────
ok([
    'company' => [
        'id'                => (int)$company['id'],
        'name'              => $company['name'],
        'email'             => $company['email'],
        'phone'             => $company['phone'],
        'website'           => $company['website'],
        'logo_path'         => $company['logo_path'],
        'is_active'         => (int)$company['is_active'],
        'subscription_plan' => $company['subscription_plan'],
        'created_at'        => $company['created_at'],
        'updated_at'        => $company['updated_at'],
        'address'           => $company['address'],
        'city'              => $company['city'],
        'country'           => $company['country'],
        'description'       => $company['description'],
        'license_number'    => $company['license_number'],
        'tax_id'            => $company['tax_id'],
    ],
    'profile' => $profile ? [
        'id'               => (int)$profile['id'],
        'industry'         => $profile['industry'],
        'employees_count'  => (int)$profile['employees_count'],
        'established_year' => $profile['established_year'],
        'address'          => $profile['address'],
        'city'             => $profile['city'],
        'state_province'   => $profile['state_province'],
        'country'          => $profile['country'],
        'postal_code'      => $profile['postal_code'],
        'description'      => $profile['description']
    ] : null,
    'payment_plan' => $paymentPlan ? [
        'id'              => (int)$paymentPlan['id'],
        'plan_name'       => $paymentPlan['plan_name'],
        'plan_type'       => $paymentPlan['plan_type'],
        'price'           => (float)$paymentPlan['price'],
        'billing_cycle'   => $paymentPlan['billing_cycle'],
        'max_users'       => (int)$paymentPlan['max_users'],
        'max_projects'    => (int)$paymentPlan['max_projects'],
        'features'        => $paymentPlan['features'] ?? [],
        'is_active'       => (int)$paymentPlan['is_active'],
        'start_date'      => $paymentPlan['start_date'],
        'renewal_date'    => $paymentPlan['renewal_date']
    ] : null,
    'stats' => [
        'total_users'    => $usersCount,
        'total_projects' => $projectsCount,
        'total_units'    => $unitsCount,
        'active_deals'   => 0  // Mock - calculated from deals table
    ]
]);
