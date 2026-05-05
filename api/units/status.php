<?php
// ============================================================
//  PATCH/POST /api/units/status.php
//  Update unit status (Multi-Tenant Safe)
// ============================================================

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/validators.php';
require_once __DIR__ . '/../_core/tenant.php';

// ─────────────────────────────
// Support PATCH + POST fallback
// ─────────────────────────────
$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['PATCH', 'POST'])) {
    fail('Method not allowed.', 405);
}

requireRole(['admin', 'agent']);

$db = getDB();
$company_id = requireCompany();

$data = json_decode(file_get_contents('php://input'), true) ?? [];

// ─────────────────────────────
// Validate input
// ─────────────────────────────
$unitId = validatePositiveInt($data['id'] ?? null);
$status = isset($data['status']) ? strtolower(trim($data['status'])) : null;

if (!$unitId || !$status) {
    fail('Unit ID and status are required.', 400);
}

if (!validateEnum($status, ['available', 'pending', 'sold'])) {
    fail('Invalid status.', 422, [
        'status' => 'Must be available, pending, or sold'
    ]);
}

try {

    // ─────────────────────────────
    // Get unit (tenant safe)
    // ─────────────────────────────
    $stmt = $db->prepare("
        SELECT id, assigned_agent_id, status
        FROM units
        WHERE id = ?
          AND company_id = ?
          AND deleted_at IS NULL
        LIMIT 1
    ");

    $stmt->execute([$unitId, $company_id]);
    $unit = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$unit) {
        fail('Unit not found.', 404);
    }

    // ─────────────────────────────
    // Permission check
    // ─────────────────────────────
    $isOwnerAgent = (
        $currentUser['role'] === 'agent' &&
        (int)$currentUser['id'] === (int)$unit['assigned_agent_id']
    );

    if ($currentUser['role'] !== 'admin' && !$isOwnerAgent) {
        fail('You do not have permission to update this unit.', 403);
    }

    // ─────────────────────────────
    // Skip update if same status
    // ─────────────────────────────
    if ($unit['status'] === $status) {
        ok([
            'id' => $unitId,
            'status' => $status
        ], 'No changes needed');
        exit;
    }

    // ─────────────────────────────
    // Update status
    // ─────────────────────────────
    $update = $db->prepare("
        UPDATE units
        SET status = ?, updated_at = NOW()
        WHERE id = ?
          AND company_id = ?
          AND deleted_at IS NULL
    ");

    $update->execute([$status, $unitId, $company_id]);

    ok([
        'id' => $unitId,
        'status' => $status
    ], 'Unit status updated successfully');

} catch (Exception $e) {
    error_log('Unit status update error: ' . $e->getMessage());
    fail('Failed to update unit status.', 500);
}