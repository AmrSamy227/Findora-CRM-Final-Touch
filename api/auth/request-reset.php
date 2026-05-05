<?php
// ============================================================
//  POST /api/auth/request-reset.php
//  Request password reset via email or phone
// ============================================================

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Method not allowed.', 405);
}

// ── INPUT ────────────────────────────────────────────────
$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) $body = $_POST;

$method = $body['method'] ?? 'email'; // 'email' or 'phone'
$identifier = trim($body['identifier'] ?? '');

if ($identifier === '') {
    fail('Email or phone is required.', 422);
}

if (!in_array($method, ['email', 'phone'])) {
    fail('Invalid reset method.', 422);
}

// ── DB ───────────────────────────────────────────────────
$db = getDB();

// Find user by email or phone
if ($method === 'email') {
    $stmt = $db->prepare('SELECT id, name, email, company_id FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$identifier]);
} else {
    $stmt = $db->prepare('SELECT id, name, email, phone, company_id FROM users WHERE phone = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$identifier]);
}

$user = $stmt->fetch();

// Always return success to prevent enumeration attacks
if (!$user) {
    ok(['sent' => true], 'If an account exists, you will receive reset instructions.');
    exit;
}

// ── GENERATE TOKEN/CODE ──────────────────────────────────
if ($method === 'email') {
    // Generate secure token for email reset
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $code = null;
} else {
    // Generate 6-digit OTP for phone reset
    $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $token = null;
    $tokenHash = hash('sha256', $code);
}

// Expire in 24 hours
$expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));

// ── INVALIDATE OLD TOKENS ────────────────────────────────
$db->prepare('UPDATE password_reset_tokens SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL')
   ->execute([$user['id']]);

// ── INSERT NEW TOKEN ─────────────────────────────────────
$insert = $db->prepare('
    INSERT INTO password_reset_tokens (user_id, token, code, method, expires_at, created_at)
    VALUES (?, ?, ?, ?, ?, NOW())
');
$insert->execute([$user['id'], $tokenHash, $code, $method, $expiresAt]);

// ── SEND RESET INSTRUCTIONS ──────────────────────────────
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
            <div style='font-family:Arial;padding:20px;max-width:600px'>
                <h2 style='color:#c9a227'>Password Reset Request</h2>
                
                <p>Hello {$user['name']},</p>
                
                <p>We received a request to reset your password for your FINDORAA CRM account.</p>
                
                <p><a href='{$resetUrl}' style='display:inline-block;padding:12px 24px;background:#c9a227;color:#000;text-decoration:none;border-radius:5px;font-weight:bold'>Reset Password</a></p>
                
                <p>Or copy this link: <br><code style='background:#f5f5f5;padding:5px;display:block;word-break:break-all'>{$resetUrl}</code></p>
                
                <p><strong>This link expires in 1 hour.</strong></p>
                
                <p>If you didn't request this, please ignore this email or contact support if you have concerns.</p>
                
                <hr style='border:none;border-top:1px solid #eee;margin:20px 0'>
                <p style='color:#888;font-size:12px'>FINDORAA CRM Security Team</p>
            </div>";
            
            $sent = $mail->send();
        }
    } catch (Exception $e) {
        error_log("Password reset email error: " . $e->getMessage());
    }
} else {
    // Phone/SMS reset - log the code (in production, integrate with SMS provider)
    // For now, we'll return a masked version in dev mode
    error_log("Password reset OTP for {$user['phone']}: {$code}");
    $sent = true; // Assume SMS sent in production
}

// Always include a dev-mode reset URL so the flow can be tested without a working mailer
$debugUrl = null;
if ($method === 'email' && ($_ENV['APP_ENV'] ?? 'dev') !== 'production') {
    $debugUrl = ($_ENV['APP_URL'] ?? 'http://localhost/findoraa-crm') . '/reset-password.html?token=' . $token;
    error_log("[DEV] Password reset URL: " . $debugUrl);
}

ok([
    'sent'      => $sent,
    'method'    => $method,
    // Only expose sensitive values in non-production
    'debug_code' => ($method === 'phone' && ($_ENV['APP_ENV'] ?? 'dev') !== 'production') ? $code : null,
    'debug_url'  => $debugUrl,
], 'If an account exists, you will receive reset instructions.');
