<?php

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Method not allowed.', 405);
}

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) $body = $_POST;

$method = $body['method'] ?? 'email'; 
$identifier = trim($body['identifier'] ?? '');

if ($identifier === '') {
    fail('Email or phone is required.', 422);
}

if (!in_array($method, ['email', 'phone'])) {
    fail('Invalid reset method.', 422);
}

$db = getDB();

if ($method === 'email') {
    $stmt = $db->prepare('SELECT id, name, email, company_id FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$identifier]);
} else {
    $stmt = $db->prepare('SELECT id, name, email, phone, company_id FROM users WHERE phone = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$identifier]);
}

$user = $stmt->fetch();

if (!$user) {
    ok(['sent' => true], 'If an account exists, you will receive reset instructions.');
    exit;
}

if ($method === 'email') {

    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $code = null;
} else {

    $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $token = null;
    $tokenHash = hash('sha256', $code);
}

$expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));

$db->prepare('UPDATE password_reset_tokens SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL')
   ->execute([$user['id']]);

$insert = $db->prepare('
    INSERT INTO password_reset_tokens (user_id, token, code, method, expires_at, created_at)
    VALUES (?, ?, ?, ?, ?, NOW())
');
$insert->execute([$user['id'], $tokenHash, $code, $method, $expiresAt]);

$sent = false;

if ($method === 'email') {
    try {
        $mail = getMailer();

        if ($mail) {
            $resetUrl = ($_ENV['APP_URL'] ?? 'http://localhost/findoraa-crm') . '/reset-password.html?token=' . $token;

            $mail->addAddress($user['email'], $user['name']);
            $mail->isHTML(true);
            $mail->Subject = "Reset Your FINDORAA Password";

            $mail->Body = "
            <div style='font-family:Arial, sans-serif; padding:20px; line-height:1.6; color:#333; max-width:600px; margin:auto; border:1px solid #eee; border-radius:10px;'>
                <h2 style='color:#6366f1; text-align:center;'>Password Reset Request</h2>
                <p>Hello <b>{$user['name']}</b>,</p>
                <p>We received a request to reset your password for your FINDORAA CRM account. Please click the button below to set a new password.</p>
                
                <div style='text-align:center; margin-top:30px; margin-bottom:30px;'>
                    <a href='{$resetUrl}' style='display:inline-block; background:#6366f1; color:white; padding:12px 25px; text-decoration:none; border-radius:6px; font-weight:bold;'>Reset Your Password</a>
                </div>
                
                <p style='color:#666; font-size:14px; text-align:center;'>
                    <b>Note:</b> This link expires in 1 hour.
                </p>
                
                <p style='margin-top:40px; font-size:12px; color:#999; text-align:center; border-top:1px solid #eee; padding-top:20px;'>
                    If you did not request this, you can safely ignore this email. Your account remains secure.
                </p>
            </div>";

            $sent = $mail->send();
        }
    } catch (Exception $e) {
        error_log("Password reset email error: " . $e->getMessage());
    }
} else {

    error_log("Password reset OTP for {$user['phone']}: {$code}");
    $sent = true; 
}

$debugUrl = null;
if ($method === 'email' && ($_ENV['APP_ENV'] ?? 'dev') !== 'production') {
    $debugUrl = ($_ENV['APP_URL'] ?? 'http://localhost/findoraa-crm') . '/reset-password.html?token=' . $token;
    error_log("[DEV] Password reset URL: " . $debugUrl);
}

ok([
    'sent'      => $sent,
    'method'    => $method,

    'debug_code' => ($method === 'phone' && ($_ENV['APP_ENV'] ?? 'dev') !== 'production') ? $code : null,
    'debug_url'  => $debugUrl,
], 'If an account exists, you will receive reset instructions.');
