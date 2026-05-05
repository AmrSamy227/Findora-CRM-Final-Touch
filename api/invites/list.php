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

// ── OPTIONAL FILTER ─────────────────────────────────────
$status = $_GET['status'] ?? ''; // pending | expired | revoked | used

$sql = "
    SELECT 
        i.id,
        i.user_id,
        i.status,
        i.expires_at,
        i.used_at,
        i.created_at,
        i.sent_at,
        i.revoked_at,
        i.resend_count,
        u.name,
        u.email
    FROM user_invites i
    JOIN users u ON u.id = i.user_id
    WHERE i.company_id = ?
";

$params = [$companyId];

// ── STATUS FILTER ───────────────────────────────────────
if ($status === 'pending') {
    $sql .= " AND i.status = 'pending' AND i.expires_at > NOW() AND i.used_at IS NULL AND i.revoked_at IS NULL";
} elseif ($status === 'expired') {
    $sql .= " AND i.expires_at <= NOW() AND i.used_at IS NULL AND i.revoked_at IS NULL";
} elseif ($status === 'revoked') {
    $sql .= " AND i.status = 'revoked'";
} elseif ($status === 'used') {
    $sql .= " AND i.used_at IS NOT NULL";
}

$sql .= " ORDER BY i.created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);

$invites = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── FORMAT RESPONSE ─────────────────────────────────────
$data = array_map(function ($i) {

    return [
        'id'            => (int)$i['id'],
        'user_id'       => (int)$i['user_id'],
        'name'          => htmlspecialchars($i['name'], ENT_QUOTES),
        'email'         => htmlspecialchars($i['email'], ENT_QUOTES),
        'status'        => $i['status'],
        'expires_at'    => $i['expires_at'],
        'used_at'       => $i['used_at'],
        'created_at'    => $i['created_at'],
        'sent_at'       => $i['sent_at'],
        'revoked_at'    => $i['revoked_at'],
        'resend_count'  => (int)$i['resend_count']
    ];

}, $invites);

// ── RESPONSE ────────────────────────────────────────────
ok([
    'invites' => $data
], 'Invites retrieved successfully');