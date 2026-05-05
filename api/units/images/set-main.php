<?php
// ============================================================
//  POST /api/units/images/set-main.php
//  Set image as main (Multi-Tenant Safe + Atomic)
// ============================================================

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../_core/db.php';
require_once __DIR__ . '/../../_core/response.php';
require_once __DIR__ . '/../../_core/auth-check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Method not allowed.', 405);
}

$data = json_decode(file_get_contents('php://input'), true);

$image_id = isset($data['image_id']) ? (int)$data['image_id'] : null;
$unit_id  = isset($data['unit_id']) ? (int)$data['unit_id'] : null;

if (!$image_id || !$unit_id) {
    fail('Image ID and Unit ID are required.', 400);
}

$db = getDB();
$company_id = $currentUser['company_id'];

try {

    // ─────────────────────────────
    // 1. VERIFY IMAGE + UNIT TOGETHER
    // ─────────────────────────────
    $stmt = $db->prepare("
        SELECT id 
        FROM unit_images
        WHERE id = ?
          AND unit_id = ?
          AND company_id = ?
        LIMIT 1
    ");

    $stmt->execute([$image_id, $unit_id, $company_id]);

    if (!$stmt->fetch()) {
        fail('Image not found or access denied.', 404);
    }

    // ─────────────────────────────
    // 2. TRANSACTION (IMPORTANT)
    // ─────────────────────────────
    $db->beginTransaction();

    // unset all
    $db->prepare("
        UPDATE unit_images
        SET is_main = 0
        WHERE unit_id = ?
          AND company_id = ?
    ")->execute([$unit_id, $company_id]);

    // set selected as main
    $db->prepare("
        UPDATE unit_images
        SET is_main = 1
        WHERE id = ?
          AND unit_id = ?
          AND company_id = ?
    ")->execute([$image_id, $unit_id, $company_id]);

    $db->commit();

    ok(null, 'Image set as main successfully');

} catch (Exception $e) {

    if ($db->inTransaction()) {
        $db->rollBack();
    }

    error_log('Set main image error: ' . $e->getMessage());
    fail('Failed to set image as main.', 500);
}