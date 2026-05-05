<?php
// ============================================================
//  DELETE /api/units/delete.php
//  Soft delete unit + cleanup images (Multi-Tenant Safe)
// ============================================================

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/roles.php';
require_once __DIR__ . '/../_core/tenant.php';
require_once __DIR__ . '/../_core/notifications.php';

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Method not allowed.', 405);
}

requireRole(['admin']);

$company_id = requireCompany();

$data = json_decode(file_get_contents('php://input'), true) ?? [];

// ─────────────────────────────
// Validate
// ─────────────────────────────
if (empty($data['id'])) {
    fail('Unit ID is required.', 400);
}

$unit_id = (int)$data['id'];

$db = getDB();

// ─────────────────────────────
// Check unit exists
// ─────────────────────────────
$check = $db->prepare("
    SELECT id, name 
    FROM units 
    WHERE id = ? 
      AND company_id = ? 
      AND deleted_at IS NULL
    LIMIT 1
");

$check->execute([$unit_id, $company_id]);

$unit = $check->fetch();
if (!$unit) {
    fail('Unit not found.', 404);
}

// ─────────────────────────────
// Soft delete unit
// ─────────────────────────────
$stmt = $db->prepare("
    UPDATE units 
    SET deleted_at = NOW(), updated_at = NOW()
    WHERE id = ? 
      AND company_id = ?
      AND deleted_at IS NULL
");

$stmt->execute([$unit_id, $company_id]);

if ($stmt->rowCount() === 0) {
    fail('Failed to delete unit.', 500);
}

// ─────────────────────────────
// HARD cleanup: unit images (important)
// ─────────────────────────────
$imgStmt = $db->prepare("
    DELETE FROM unit_images 
    WHERE unit_id = ? 
      AND company_id = ?
");

$imgStmt->execute([$unit_id, $company_id]);

// ─────────────────────────────
// RESPONSE
// ─────────────────────────────
ok([
    'id' => $unit_id,
    'deleted' => true
], 'Unit deleted successfully');

// ── Notification ──
createNotification(
    $company_id,
    'unit',
    'Unit Removed',
    "Unit '{$unit['name']}' has been deleted from the system.",
    null,
    null,
    'unit'
);