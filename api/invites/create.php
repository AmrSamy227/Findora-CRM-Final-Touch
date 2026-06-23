<?php

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/roles.php';
require_once __DIR__ . '/../_core/mailer.php';

requireAuth();
requireRole(['admin', 'hr']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Method not allowed', 405);
}

$db = getDB();

$body = json_decode(file_get_contents("php://input"), true);

$name  = trim($body['name'] ?? '');
$email = trim($body['email'] ?? '');
$role  = $body['role'] ?? 'agent';

if ($name === '' || mb_strlen($name) < 2) {
    fail('Invalid name', 422);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fail('Invalid email', 422);
}

if (!in_array($role, ['admin', 'hr', 'agent'])) {
    fail('Invalid role', 422);
}

$stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND company_id = ? LIMIT 1");
$stmt->execute([$email, $currentUser['company_id']]);

if ($stmt->fetch()) {
    fail('User already exists', 409);
}

$token = bin2hex(random_bytes(32));
$hash  = hash('sha256', $token);

$db->beginTransaction();

try {

    $db->prepare("
        INSERT INTO users 
        (name, email, role, company_id, is_active, created_at)
        VALUES (?, ?, ?, ?, 0, NOW())
    ")->execute([
        $name,
        $email,
        $role,
        $currentUser['company_id']
    ]);

    $userId = $db->lastInsertId();

    $db->prepare("
        INSERT INTO user_invites 
        (user_id, company_id, token, status, expires_at, sent_at, resend_count, created_at)
        VALUES (?, ?, ?, 'pending', DATE_ADD(NOW(), INTERVAL 1 DAY), NOW(), 0, NOW())
    ")->execute([
        $userId,
        $currentUser['company_id'],
        $hash
    ]);

    $db->commit();

} catch (Exception $e) {
    $db->rollBack();
    error_log($e->getMessage());
    fail('Failed to create invite', 500);
}

$link = ($_ENV['APP_URL'] ?? 'http://localhost') 
      . "/set-password.html?token=" . $token;

$emailSent = false;

try {
    $mail = getMailer();

    if ($mail) {
        $mail->addAddress($email, $name);
        $mail->isHTML(true);
        $mail->Subject = "You're invited to FINDORAA";

        $mail->Body = "
        <div style='font-family:Arial, sans-serif; padding:20px; line-height:1.6; color:#333; max-width:600px; margin:auto; border:1px solid #eee; border-radius:10px;'>
            <h2 style='color:#6366f1; text-align:center;'>Welcome to FINDORAA</h2>
            <p>Hello <b>{$name}</b>,</p>
            <p>You have been invited to join the FINDORAA CRM system. Please click the button below to set your account password and get started.</p>
            
            <div style='text-align:center; margin-top:30px; margin-bottom:30px;'>
                <a href='{$link}' style='display:inline-block; background:#6366f1; color:white; padding:12px 25px; text-decoration:none; border-radius:6px; font-weight:bold;'>Set Your Password</a>
            </div>
            
            <p style='color:#666; font-size:14px; text-align:center;'>
                Note: This link will expire in 24 hours.
            </p>
            
            <p style='margin-top:40px; font-size:12px; color:#999; text-align:center; border-top:1px solid #eee; padding-top:20px;'>
                If you were not expecting this invitation, you can safely ignore this email.
            </p>
        </div>
        ";

        $emailSent = $mail->send();
    }

} catch (Exception $e) {
    error_log("Invite email error: " . $e->getMessage());
}

ok([
    'invite_link' => $link,
    'email_sent'  => $emailSent
], 'Invite sent successfully');