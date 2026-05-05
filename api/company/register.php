<?php
header('Content-Type: application/json; charset=utf-8');

require_once '../_core/db.php';
require_once '../_core/response.php';
require_once '../_core/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Method not allowed', 405);
    exit;
}

try {

    $data = json_decode(file_get_contents("php://input"), true);

    if (!$data) {
        fail('Invalid JSON', 400);
        exit;
    }

    /* =============================
        INPUTS
    ============================= */
    $company = trim($data['company_name'] ?? '');
    $email   = trim($data['email'] ?? '');
    $phone   = trim($data['phone'] ?? '');
    $address = trim($data['address'] ?? '');
    $city    = trim($data['city'] ?? '');
    $country = trim($data['country'] ?? '');
    $description = trim($data['description'] ?? '');
    $plan_id = intval($data['plan_id'] ?? 0);
    $billing_cycle = trim($data['billing_cycle'] ?? 'monthly');

    if (strlen($company) < 2) {
        fail('Company name is required', 422);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fail('Invalid email', 422);
        exit;
    }

    if (empty($phone)) {
        fail('Phone is required', 422);
        exit;
    }

    if ($plan_id <= 0) {
        fail('Invalid plan', 422);
        exit;
    }

    $db = getDB();

    /* =============================
        CHECK DUPLICATE
    ============================= */
    $stmt = $db->prepare("SELECT id FROM companies WHERE email = ?");
    $stmt->execute([$email]);

    if ($stmt->fetch()) {
        fail('Company already exists with this email', 409);
        exit;
    }

    /* =============================
        GET PLAN
    ============================= */
    $stmt = $db->prepare("SELECT id, price FROM subscription_plans WHERE id = ?");
    $stmt->execute([$plan_id]);
    $plan = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$plan) {
        fail('Plan not found', 404);
        exit;
    }

    $db->beginTransaction();

    try {

        /* 1. CREATE COMPANY */
        $plan_name_enum = 'basic';
        if ($plan_id == 2) $plan_name_enum = 'pro';
        if ($plan_id == 3) $plan_name_enum = 'enterprise';

        $stmt = $db->prepare("
            INSERT INTO companies (name, email, phone, address, city, country, description, subscription_plan, is_active, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())
        ");
        $stmt->execute([$company, $email, $phone, $address, $city, $country, $description, $plan_name_enum]);
        $company_id = $db->lastInsertId();

        /* 2. SUBSCRIPTION */
        $end_date_modifier = ($billing_cycle === 'yearly') ? '+1 year' : '+30 days';
        
        $stmt = $db->prepare("
            INSERT INTO subscriptions (company_id, plan_id, start_date, end_date, status, created_at)
            VALUES (?, ?, ?, ?, 'active', NOW())
        ");

        $stmt->execute([
            $company_id,
            $plan_id,
            date('Y-m-d'),
            date('Y-m-d', strtotime($end_date_modifier))
        ]);

        $subscription_id = $db->lastInsertId();

        /* 3. PAYMENT */
        $transaction = 'TXN-' . $company_id . '-' . time();
        $amount = ($billing_cycle === 'yearly') ? ($plan['price'] * 9.6) : $plan['price'];

        $stmt = $db->prepare("
            INSERT INTO payments (company_id, subscription_id, amount, status, payment_method, transaction_ref, created_at)
            VALUES (?, ?, ?, 'paid', 'fake_card', ?, NOW())
        ");

        $stmt->execute([
            $company_id,
            $subscription_id,
            $amount,
            $transaction
        ]);

        /* 4. CREATE USER */
        $password = generateSecurePass(10);
        $hash = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $db->prepare("
            INSERT INTO users (name, email, password_hash, role, company_id, is_active, created_at)
            VALUES (?, ?, ?, 'admin', ?, 1, NOW())
        ");

        $stmt->execute([
            $company . " Admin",
            $email,
            $hash,
            $company_id
        ]);

        $db->commit();

        /* =============================
            EMAIL
        ============================= */
        $email_sent = false;

        try {
            $email_sent = sendMail($email, $company, $password);
        } catch (Exception $e) {
            error_log("EMAIL ERROR: " . $e->getMessage());
        }

        /* =============================
            RESPONSE
        ============================= */
        ok([
            "company_id" => $company_id,
            "subscription_id" => $subscription_id,
            "email_sent" => $email_sent,
            "debug_password" => $password // 🔥 remove later in production
        ], "Company created successfully", 201);

    } catch (Exception $e) {
        $db->rollBack();
        error_log("REGISTER ERROR: " . $e->getMessage());
        fail("Failed to create company", 500);
    }

} catch (Exception $e) {
    error_log("ENDPOINT ERROR: " . $e->getMessage());
    fail("Server error", 500);
}

/* =============================
   PASSWORD GENERATOR
============================= */
function generateSecurePass($len = 10) {
    $chars = "ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789@#$%";
    $pass = "";

    for ($i = 0; $i < $len; $i++) {
        $pass .= $chars[random_int(0, strlen($chars) - 1)];
    }

    return $pass;
}

/* =============================
   EMAIL FUNCTION
============================= */
function sendMail($email, $company, $password) {

    $mail = getMailer();

    if (!$mail) return false;

    try {

        $mail->clearAddresses();
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = "FINDORAA CRM - Login Credentials";

        $mail->Body = "
        <div style='font-family:Arial;padding:20px'>
            <h2>Welcome to FINDORAA</h2>

            <p><b>Company:</b> $company</p>
            <p><b>Email:</b> $email</p>
            <p><b>Password:</b> $password</p>

            <p>Please login and change your password immediately.</p>
        </div>";

        return $mail->send();

    } catch (Exception $e) {
        error_log("MAIL SEND ERROR: " . $e->getMessage());
        return false;
    }
}