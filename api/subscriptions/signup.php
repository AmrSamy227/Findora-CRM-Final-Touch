<?php
/**
 * POST /api/subscriptions/signup.php
 * 
 * Real Subscription Signup Flow
 * 
 * 1. Create new company
 * 2. Set subscription plan & dates
 * 3. Create admin user
 * 4. Set session
 * 5. Return company_id for redirect
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Method not allowed', 405);
    exit;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

try {
    // ============================================================
    // 1. PARSE INPUT
    // ============================================================
    $data = json_decode(file_get_contents("php://input"), true);

    if (!$data) {
        fail('Invalid JSON', 400);
        exit;
    }

    // Plan from URL parameter (free/pro/enterprise)
    $plan = trim($_GET['plan'] ?? 'free');
    if (!in_array($plan, ['free', 'pro', 'enterprise'])) {
        fail('Invalid plan', 422);
        exit;
    }

    // Company info
    $company_name = trim($data['company_name'] ?? '');
    $email = trim($data['email'] ?? '');
    $phone = trim($data['phone'] ?? '');
    $billing_email = trim($data['billing_email'] ?? $email);
    $address = trim($data['address'] ?? '');
    $logo = trim($data['logo'] ?? '');

    // Admin user password
    $admin_password = trim($data['admin_password'] ?? '');

    // ============================================================
    // 2. VALIDATE
    // ============================================================
    if (strlen($company_name) < 2) {
        fail('Company name required', 422);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fail('Invalid email', 422);
        exit;
    }

    if (empty($phone)) {
        fail('Phone required', 422);
        exit;
    }

    if (strlen($admin_password) < 6) {
        fail('Password must be at least 6 characters', 422);
        exit;
    }

    // ============================================================
    // 3. CHECK DUPLICATE COMPANY EMAIL
    // ============================================================
    $db = getDB();

    $stmt = $db->prepare("SELECT id FROM companies WHERE email = ?");
    $stmt->execute([$email]);

    if ($stmt->fetch()) {
        fail('Company already registered with this email', 409);
        exit;
    }

    // ============================================================
    // 4. START TRANSACTION
    // ============================================================
    $db->beginTransaction();

    try {
        // ========================================================
        // CREATE COMPANY
        // ========================================================
        $subscription_start = date('Y-m-d');
        
        // Calculate subscription end based on plan
        $subscription_end = date('Y-m-d', strtotime('+1 month')); // All plans get 1 month

        $default_settings = json_encode([
            'theme' => 'dark',
            'notifications' => true,
            'language' => 'en'
        ]);

        $stmt = $db->prepare("
            INSERT INTO companies (
                name, 
                email, 
                phone, 
                address, 
                logo_path, 
                subscription_plan,
                subscription_status,
                subscription_start,
                subscription_end,
                settings,
                billing_email,
                is_active,
                created_at,
                updated_at
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW()
            )
        ");

        $stmt->execute([
            $company_name,
            $email,
            $phone,
            $address ?: null,
            $logo ?: null,
            $plan, // free/pro/enterprise
            'active',
            $subscription_start,
            $subscription_end,
            $default_settings,
            $billing_email
        ]);

        $company_id = (int)$db->lastInsertId();

        // ========================================================
        // CREATE ADMIN USER
        // ========================================================
        $password_hash = password_hash($admin_password, PASSWORD_BCRYPT);

        $admin_email = $data['admin_email'] ?? $email; // Admin email can be different

        // Check if this admin email already exists
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$admin_email]);
        if ($stmt->fetch()) {
            throw new Exception('Admin email already exists');
        }

        $stmt = $db->prepare("
            INSERT INTO users (
                name,
                email,
                phone,
                password_hash,
                role,
                company_id,
                is_active,
                status,
                created_at,
                updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, 1, 'active', NOW(), NOW())
        ");

        $admin_name = $data['admin_name'] ?? explode('@', $admin_email)[0];

        $stmt->execute([
            $admin_name,
            $admin_email,
            $phone,
            $password_hash,
            'admin', // Role = admin
            $company_id,
        ]);

        $user_id = (int)$db->lastInsertId();

        // ========================================================
        // CREATE USER PROFILE
        // ========================================================
        $stmt = $db->prepare("
            INSERT INTO user_profiles (
                user_id,
                company_id,
                phone,
                commission_rate,
                created_at,
                updated_at
            ) VALUES (?, ?, ?, 2.50, NOW(), NOW())
        ");

        $stmt->execute([$user_id, $company_id, $phone]);

        // ========================================================
        // COMMIT TRANSACTION
        // ========================================================
        $db->commit();

        // ========================================================
        // SET SESSION
        // ========================================================
        $_SESSION['user_id'] = $user_id;
        $_SESSION['company_id'] = $company_id;
        $_SESSION['role'] = 'admin';
        $_SESSION['email'] = $admin_email;
        $_SESSION['name'] = $admin_name;

        // ========================================================
        // SUCCESS RESPONSE
        // ========================================================
        ok([
            'message' => 'Subscription successful',
            'company_id' => $company_id,
            'user_id' => $user_id,
            'redirect' => 'company-profile.html'
        ]);

    } catch (Exception $e) {
        $db->rollBack();
        throw $e;
    }

} catch (Exception $e) {
    error_log('[SIGNUP ERROR] ' . $e->getMessage());
    fail('Signup failed: ' . $e->getMessage(), 500);
}
