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

// ── INPUT ────────────────────────────────────────────────
$id = $_POST['invite_id'] ?? null;

if (!$id) {
    fail('Invite ID is required', 422);
}

// ── FETCH INVITE (SECURE SCOPING) ────────────────────────
$stmt = $db->prepare("
    SELECT id, status, used_at, revoked_at
    FROM user_invites
    WHERE id = ? AND company_id = ?
    LIMIT 1
");

$stmt->execute([$id, $companyId]);
$invite = $stmt->fetch();

if (!$invite) {
    fail('Invite not found', 404);
}

// ── BUSINESS RULES ───────────────────────────────────────
if ($invite['used_at']) {
    fail('Cannot revoke an already accepted invite', 400);
}

if ($invite['revoked_at']) {
    fail('Invite already revoked', 400);
}

// ── UPDATE ───────────────────────────────────────────────
$db->prepare("
    UPDATE user_invites
    SET status = 'revoked',
        revoked_at = NOW()
    WHERE id = ? AND company_id = ?
")->execute([$id, $companyId]);

// ── RESPONSE ────────────────────────────────────────────
ok([], 'Invite revoked successfully');