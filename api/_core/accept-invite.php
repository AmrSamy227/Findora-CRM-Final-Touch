<?php
// ============================================================
//  POST /api/auth/accept-invite.php
//  Accept invite & set password (first login setup)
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

$token       = trim($body['token'] ?? '');
$password    = $body['password'] ?? '';
$confirmPass = $body['confirm_password'] ?? '';

// ── VALIDATION ───────────────────────────────────────────
$errors = [];

if ($token === '') {
    fail('Invalid invite token.', 422);
}

if ($password === '') {
    $errors['password'] = 'Password is required.';
} elseif (mb_strlen($password) < 8) {
    $errors['password'] = 'Password must be at least 8 characters.';
} elseif (!preg_match('/[A-Z]/', $password)) {
    $errors['password'] = 'Must contain at least one uppercase letter.';
} elseif (!preg_match('/[0-9]/', $password)) {
    $errors['password'] = 'Must contain at least one number.';
}

if ($confirmPass !== $password) {
    $errors['confirm_password'] = 'Passwords do not match.';
}

if ($errors) {
    fail('Validation failed.', 422, $errors);
}

// ── DB ───────────────────────────────────────────────────
$db = getDB();

$tokenHash = hash('sha256', $token);

// ── FIND INVITE (SECURE + TENANT SAFE) ──────────────────
$stmt = $db->prepare("
    SELECT 
        i.id,
        i.user_id,
        i.expires_at,
        i.used_at,
        i.revoked_at,
        i.status,
        u.email,
        u.name,
        u.company_id
    FROM user_invites i
    JOIN users u ON u.id = i.user_id
    WHERE i.token = ?
    LIMIT 1
");

$stmt->execute([$tokenHash]);
$invite = $stmt->fetch();

// ── VALIDATION ───────────────────────────────────────────
if (!$invite) {
    fail('Invalid invite link.', 400);
}

if ($invite['revoked_at']) {
    fail('This invite has been revoked.', 400);
}

if ($invite['used_at']) {
    fail('This invite has already been used.', 400);
}

if (strtotime($invite['expires_at']) < time()) {

    // mark expired (safe tracking)
    $db->prepare("
        UPDATE user_invites 
        SET status = 'expired'
        WHERE id = ?
    ")->execute([$invite['id']]);

    fail('Invite link has expired.', 400);
}

// ── PASSWORD HASH ────────────────────────────────────────
$newHash = password_hash($password, PASSWORD_BCRYPT);

// ── TRANSACTION ──────────────────────────────────────────
$db->beginTransaction();

try {

    // activate user
    $db->prepare("
        UPDATE users 
        SET password_hash = ?, 
            is_active = 1,
            updated_at = NOW()
        WHERE id = ?
    ")->execute([
        $newHash,
        $invite['user_id']
    ]);

    // mark invite as accepted
    $db->prepare("
        UPDATE user_invites 
        SET used_at = NOW(),
            status = 'accepted'
        WHERE id = ?
    ")->execute([$invite['id']]);

    $db->commit();

} catch (Exception $e) {
    $db->rollBack();
    error_log("Accept Invite Error: " . $e->getMessage());
    fail('Failed to activate account.', 500);
}

// ── LOG (SAAS AUDIT) ─────────────────────────────────────
require_once __DIR__ . '/../_core/multitenant-helpers.php';

logCompanyAction(
    $invite['company_id'],
    $invite['user_id'],
    'invite_accepted',
    'User accepted invitation and activated account',
    $db
);

// ── OPTIONAL WELCOME EMAIL ───────────────────────────────
try {
    $mail = getMailer();

    if ($mail) {
        $mail->clearAddresses();

        $mail->addAddress($invite['email'], $invite['name']);
        $mail->isHTML(true);
        $mail->Subject = "Welcome to FINDORAA CRM";

        $mail->Body = "
        <div style='font-family:Arial;padding:20px;max-width:600px'>
            <h2 style='color:#c9a227'>Welcome 🎉</h2>

            <p>Hello <b>{$invite['name']}</b>,</p>

            <p>Your account is now active.</p>

            <p>You can now log in and start using FINDORAA CRM.</p>
        </div>";

        $mail->send();
    }

} catch (Exception $e) {
    error_log("Welcome email error: " . $e->getMessage());
}

// ── RESPONSE ─────────────────────────────────────────────
ok([
    'user' => [
        'id'     => (int)$invite['user_id'],
        'email'  => $invite['email'],
        'name'   => $invite['name'],
        'status' => 'active'
    ]
], 'Account activated successfully.');