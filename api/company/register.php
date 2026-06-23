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

    $stmt = $db->prepare("SELECT id FROM companies WHERE email = ?");
    $stmt->execute([$email]);

    if ($stmt->fetch()) {
        fail('Company already exists with this email', 409);
        exit;
    }

    $stmt = $db->prepare("SELECT id, price FROM subscription_plans WHERE id = ?");
    $stmt->execute([$plan_id]);
    $plan = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$plan) {
        fail('Plan not found', 404);
        exit;
    }

    $db->beginTransaction();

    try {

        $plan_name_enum = 'basic';
        if ($plan_id == 2) $plan_name_enum = 'pro';
        if ($plan_id == 3) $plan_name_enum = 'enterprise';

        $stmt = $db->prepare("
            INSERT INTO companies (name, email, phone, address, city, country, description, subscription_plan, is_active, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())
        ");
        $stmt->execute([$company, $email, $phone, $address, $city, $country, $description, $plan_name_enum]);
        $company_id = $db->lastInsertId();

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

        $email_sent = false;

        try {
            $email_sent = sendMail($email, $company, $password);
        } catch (Exception $e) {
            error_log("EMAIL ERROR: " . $e->getMessage());
        }

        ok([
            "company_id" => $company_id,
            "subscription_id" => $subscription_id,
            "email_sent" => $email_sent,
            "debug_password" => $password 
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

function generateSecurePass($len = 10) {
    $chars = "ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789@#$%";
    $pass = "";

    for ($i = 0; $i < $len; $i++) {
        $pass .= $chars[random_int(0, strlen($chars) - 1)];
    }

    return $pass;
}

function sendMail($email, $company, $password) {

    $mail = getMailer();

    if (!$mail) {
        error_log("❌ MAIL ERROR: getMailer() returned null. Check .env configuration.");
        return false;
    }

    try {

        $mail->clearAddresses();
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = "FINDORAA CRM - Login Credentials";

        $appUrl = $_ENV['APP_URL'] ?? 'http://localhost/Findoraa-crm';
        
        $mail->Body = "
        <div style='font-family:Arial, sans-serif; padding:20px; line-height:1.6; color:#333; max-width:600px; margin:auto; border:1px solid #eee; border-radius:10px;'>
            <h2 style='color:#6366f1; text-align:center;'>Welcome to FINDORAA</h2>
            <p>Hello,</p>
            <p>Your company account has been successfully created. You can now access your CRM dashboard using the credentials below.</p>
            
            <div style='background:#f9fafb; padding:15px; border-radius:8px; margin:20px 0; border:1px solid #edf2f7;'>
                <p style='margin:5px 0;'><b>Company:</b> $company</p>
                <p style='margin:5px 0;'><b>Email:</b> $email</p>
                <p style='margin:5px 0;'><b>Password:</b> <span style='background:#fff; padding:2px 6px; border:1px solid #ddd; border-radius:4px; font-family:monospace; color:#4f46e5;'>$password</span></p>
            </div>

            <p style='color:#666; font-size:14px;'>For security, we recommend logging in and changing your password immediately.</p>
            
            <div style='text-align:center; margin-top:30px;'>
                <a href='{$appUrl}/login.html' style='display:inline-block; background:#6366f1; color:white; padding:12px 25px; text-decoration:none; border-radius:6px; font-weight:bold; margin-right:10px;'>Login to Dashboard</a>
                <a href='{$appUrl}/reset-password.html' style='display:inline-block; background:#fff; color:#6366f1; padding:12px 25px; text-decoration:none; border:1px solid #6366f1; border-radius:6px; font-weight:bold;'>Reset Password</a>
            </div>
            
            <p style='margin-top:40px; font-size:12px; color:#999; text-align:center; border-top:1px solid #eee; padding-top:20px;'>
                If you did not request this account, please ignore this email.
            </p>
        </div>";

        $sent = $mail->send();
        if (!$sent) {
            error_log("❌ MAIL SEND FAILURE: " . $mail->ErrorInfo);
        }
        return $sent;

    } catch (Exception $e) {
        error_log("❌ MAIL SEND EXCEPTION: " . $e->getMessage());
        return false;
    }
}