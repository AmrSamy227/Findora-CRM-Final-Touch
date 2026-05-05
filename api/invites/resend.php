<?php

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/auth-check.php';

requireAuth();

$db = getDB();

$companyId = $currentUser['company_id'] ?? null;

if (!$companyId) {
    fail('Company not found', 403);
}

$body = json_decode(file_get_contents("php://input"), true);
$inviteId = $body['invite_id'] ?? null;

if (!$inviteId) {
    fail('Invite ID is required', 422);
}

// ── GET INVITE (SCOPED) ─────────────────────────────────
$stmt = $db->prepare("
    SELECT *
    FROM user_invites
    WHERE id = ? AND company_id = ?
    LIMIT 1
");

$stmt->execute([$inviteId, $companyId]);
$invite = $stmt->fetch();

if (!$invite) {
    fail('Invite not found', 404);
}

// ── STATUS CHECKS ────────────────────────────────────────
if ($invite['used_at']) {
    fail('Invite already accepted', 400);
}

if ($invite['revoked_at']) {
    fail('Invite is revoked', 400);
}

if (strtotime($invite['expires_at']) < time()) {
    fail('Invite already expired', 400);
}

// ── GENERATE NEW TOKEN ───────────────────────────────────
$newToken = bin2hex(random_bytes(32));
$newHash  = hash('sha256', $newToken);

// ── UPDATE INVITE ────────────────────────────────────────
$db->prepare("
    UPDATE user_invites 
    SET 
        token = ?,
        status = 'pending',
        resend_count = resend_count + 1,
        sent_at = NOW(),
        expires_at = DATE_ADD(NOW(), INTERVAL 1 DAY)
    WHERE id = ?
")->execute([
    $newHash,
    $inviteId
]);

// ── BUILD LINK ──────────────────────────────────────────
$link = ($_ENV['APP_URL'] ?? 'http://localhost') 
      . "/set-password.html?token=" . $newToken;

// ── RESPONSE ────────────────────────────────────────────
ok([
    'invite_link' => $link,
    'resend_count' => (int)($invite['resend_count'] + 1)
], 'Invite resent successfully');