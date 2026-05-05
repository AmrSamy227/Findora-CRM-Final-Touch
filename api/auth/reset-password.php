<?php
// ============================================================
//  POST /api/auth/reset-password.php
//  Reset password using token (email) or code (phone)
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

$token       = $body['token'] ?? '';
$code        = $body['code'] ?? '';
$newPassword = $body['new_password'] ?? '';
$confirmPassword = $body['confirm_password'] ?? '';

// ── VALIDATION ───────────────────────────────────────────
$errors = [];

if ($token === '' && $code === '') {
    fail('Reset token or code is required.', 422);
}

if ($newPassword === '') {
    $errors['new_password'] = 'New password is required.';
} elseif (mb_strlen($newPassword) < 8) {
    $errors['new_password'] = 'Password must be at least 8 characters.';
} elseif (!preg_match('/[A-Z]/', $newPassword)) {
    $errors['new_password'] = 'Password must contain at least one uppercase letter.';
} elseif (!preg_match('/[0-9]/', $newPassword)) {
    $errors['new_password'] = 'Password must contain at least one number.';
}

if ($confirmPassword !== $newPassword) {
    $errors['confirm_password'] = 'Passwords do not match.';
}

if ($errors) {
    fail('Validation failed.', 422, $errors);
}

// ── DB ───────────────────────────────────────────────────
$db = getDB();

// Determine which method was used
$tokenHash = $token !== '' ? hash('sha256', $token) : hash('sha256', $code);

// Find valid reset token
$stmt = $db->prepare('
    SELECT rt.id, rt.user_id, rt.method, u.name, u.email, u.company_id
    FROM password_reset_tokens rt
    JOIN users u ON u.id = rt.user_id
    WHERE rt.token = ?
      AND rt.used_at IS NULL
      AND rt.expires_at > NOW()
      AND u.is_active = 1
    LIMIT 1
');
$stmt->execute([$tokenHash]);
$resetToken = $stmt->fetch();

if (!$resetToken) {
    // Distinguish between wrong token vs. expired token for better UX
    $checkAny = $db->prepare('SELECT used_at, expires_at FROM password_reset_tokens WHERE token = ? LIMIT 1');
    $checkAny->execute([$tokenHash]);
    $anyRow = $checkAny->fetch();
    if ($anyRow) {
        if ($anyRow['used_at']) {
            fail('This reset link has already been used. Please request a new one.', 400);
        } else {
            fail('This reset link has expired (valid for 24 hours). Please request a new one.', 400);
        }
    }
    fail('Invalid reset link. Please request a new password reset.', 400);
}

// ── UPDATE PASSWORD ──────────────────────────────────────
$newHash = password_hash($newPassword, PASSWORD_BCRYPT);

$db->beginTransaction();

try {
    // Update password
    $update = $db->prepare('UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?');
    $update->execute([$newHash, $resetToken['user_id']]);
    
    // Mark token as used
    $db->prepare('UPDATE password_reset_tokens SET used_at = NOW() WHERE id = ?')
       ->execute([$resetToken['id']]);
    
    // Invalidate all other tokens for this user
    $db->prepare('UPDATE password_reset_tokens SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL')
       ->execute([$resetToken['user_id']]);
    
    $db->commit();
} catch (Exception $e) {
    $db->rollBack();
    error_log("Password reset error: " . $e->getMessage());
    fail('Failed to reset password. Please try again.', 500);
}

// ── LOG ACTION ───────────────────────────────────────────
try {
    require_once __DIR__ . '/../_core/multitenant-helpers.php';
    logCompanyAction(
        $resetToken['company_id'],
        $resetToken['user_id'],
        'password_reset',
        'Password reset via ' . $resetToken['method'],
        $db
    );
} catch (Exception $logEx) {
    error_log('Password reset log error: ' . $logEx->getMessage());
}

// ── SEND CONFIRMATION EMAIL ──────────────────────────────
try {
    $mail = getMailer();
    
    if ($mail) {
        $mail->addAddress($resetToken['email'], $resetToken['name']);
        $mail->isHTML(true);
        $mail->Subject = "Your FINDORAA Password Was Changed";
        
        $mail->Body = "
        <div style='font-family:Arial;padding:20px;max-width:600px'>
            <h2 style='color:#c9a227'>Password Changed Successfully</h2>
            
            <p>Hello {$resetToken['name']},</p>
            
            <p>Your FINDORAA CRM password has been successfully reset.</p>
            
            <p>If you did not make this change, please contact support immediately.</p>
            
            <hr style='border:none;border-top:1px solid #eee;margin:20px 0'>
            <p style='color:#888;font-size:12px'>FINDORAA CRM Security Team</p>
        </div>";
        
        $mail->send();
    }
} catch (Exception $e) {
    error_log("Password reset confirmation email error: " . $e->getMessage());
}

ok([], 'Password reset successfully. You can now log in with your new password.');
