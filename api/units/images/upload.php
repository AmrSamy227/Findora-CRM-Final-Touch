<?php
// ============================================================
//  POST /api/units/images/upload.php
// ============================================================

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../_core/db.php';
require_once __DIR__ . '/../../_core/response.php';
require_once __DIR__ . '/../../_core/auth-check.php';
require_once __DIR__ . '/../../_core/roles.php';
require_once __DIR__ . '/../../_core/tenant.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Method not allowed.', 405);
}

requireRole(['admin', 'agent']);

$unit_id = isset($_POST['unit_id']) ? (int)$_POST['unit_id'] : 0;
$set_as_main = isset($_POST['set_as_main']) ? (int)$_POST['set_as_main'] : 0;

if (!$unit_id) {
    fail('Unit ID is required.', 400);
}

$db = getDB();
$company_id = requireCompany();

try {

    // ───────── VERIFY UNIT ─────────
    $stmt = $db->prepare("
        SELECT id 
        FROM units 
        WHERE id = ? AND company_id = ? AND deleted_at IS NULL
        LIMIT 1
    ");
    $stmt->execute([$unit_id, $company_id]);

    if (!$stmt->fetch()) {
        fail('Unit not found.', 404);
    }

    // ───────── HANDLE FILE OR URL ─────────
    $imagePath = null;

    // CASE 1: FILE UPLOAD
    if (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {

        $file = $_FILES['image'];

        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $mime = mime_content_type($file['tmp_name']);

        if (!in_array($mime, $allowed)) {
            fail('Invalid image type: ' . $mime, 400);
        }

        if ($file['size'] > 5 * 1024 * 1024) {
            fail('Image too large (max 5MB).', 400);
        }

        $uploadDir = __DIR__ . '/../../../uploads/units/';

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION) ?: 'jpg';

        $filename = 'unit_' . $unit_id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;

        $fullPath = $uploadDir . $filename;

        if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
            fail('Failed to move uploaded file.', 500);
        }

        $imagePath = 'uploads/units/' . $filename;
    }

    // CASE 2: IMAGE URL
    elseif (!empty($_POST['image_url'])) {

        $url = trim($_POST['image_url']);

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            fail('Invalid image URL.', 400);
        }

        // check if it's actually an image
        $headers = @get_headers($url, 1);

        if (!$headers || strpos($headers['Content-Type'] ?? '', 'image') === false) {
            fail('URL is not a valid image.', 400);
        }

        $imagePath = $url;
    }

    else {
        fail('No image provided.', 400);
    }

    // ───────── CHECK EXISTING IMAGES ─────────
    $check = $db->prepare("
        SELECT COUNT(*) 
        FROM unit_images 
        WHERE unit_id = ? AND company_id = ?
    ");
    $check->execute([$unit_id, $company_id]);

    $hasImages = (int)$check->fetchColumn() > 0;

    if (!$hasImages) {
        $set_as_main = 1;
    }

    // ───────── RESET MAIN IF NEEDED ─────────
    if ($set_as_main) {
        $db->prepare("
            UPDATE unit_images
            SET is_main = 0
            WHERE unit_id = ? AND company_id = ?
        ")->execute([$unit_id, $company_id]);
    }

    // ───────── SORT ORDER ─────────
    $orderStmt = $db->prepare("
        SELECT COALESCE(MAX(sort_order), 0) + 1
        FROM unit_images
        WHERE unit_id = ? AND company_id = ?
    ");
    $orderStmt->execute([$unit_id, $company_id]);

    $sortOrder = (int)$orderStmt->fetchColumn();

    // ───────── INSERT IMAGE ─────────
    $insert = $db->prepare("
        INSERT INTO unit_images
        (unit_id, company_id, image_path, is_main, sort_order, uploaded_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");

    $ok = $insert->execute([
        $unit_id,
        $company_id,
        $imagePath,
        $set_as_main,
        $sortOrder
    ]);

    if (!$ok) {
        fail('DB insert failed.', 500);
    }

    ok([
        'image_id' => (int)$db->lastInsertId(),
        'image_path' => $imagePath,
        'is_main' => $set_as_main,
        'sort_order' => $sortOrder
    ], 'Image uploaded successfully');

} catch (Exception $e) {
    error_log("UPLOAD ERROR: " . $e->getMessage());
    fail('Server error while uploading image.', 500);
}