<?php
// ============================================================
//  POST /api/units/images/delete.php
//  Delete unit image (Multi-Tenant Safe + Safe cleanup)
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
    // 1. VERIFY IMAGE OWNERSHIP
    // ─────────────────────────────
    $stmt = $db->prepare("
        SELECT image_path, is_main
        FROM unit_images
        WHERE id = ?
          AND unit_id = ?
          AND company_id = ?
        LIMIT 1
    ");

    $stmt->execute([$image_id, $unit_id, $company_id]);

    $image = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$image) {
        fail('Image not found or access denied.', 404);
    }

    // ─────────────────────────────
    // 2. START TRANSACTION
    // ─────────────────────────────
    $db->beginTransaction();

    // delete from DB
    $del = $db->prepare("
        DELETE FROM unit_images
        WHERE id = ?
          AND unit_id = ?
          AND company_id = ?
    ");

    $del->execute([$image_id, $unit_id, $company_id]);

    // ─────────────────────────────
    // 3. FIX MAIN IMAGE IF NEEDED
    // ─────────────────────────────
    if ((int)$image['is_main'] === 1) {

        $fallback = $db->prepare("
            SELECT id
            FROM unit_images
            WHERE unit_id = ?
              AND company_id = ?
            ORDER BY sort_order ASC, id ASC
            LIMIT 1
        ");

        $fallback->execute([$unit_id, $company_id]);
        $newMain = $fallback->fetch();

        if ($newMain) {
            $db->prepare("
                UPDATE unit_images
                SET is_main = 1
                WHERE id = ?
            ")->execute([$newMain['id']]);
        }
    }

    $db->commit();

    // ─────────────────────────────
    // 4. SAFE FILE DELETE
    // ─────────────────────────────
    $filePath = realpath(__DIR__ . '/../../../' . $image['image_path']);

    $basePath = realpath(__DIR__ . '/../../../uploads/units/');

    if ($filePath && $basePath && str_starts_with($filePath, $basePath)) {
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }

    ok(null, 'Image deleted successfully');

} catch (Exception $e) {

    if ($db->inTransaction()) {
        $db->rollBack();
    }

    error_log('Delete image error: ' . $e->getMessage());

    fail('Failed to delete image.', 500);
}