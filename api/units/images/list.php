<?php
// ============================================================
//  GET /api/units/images/list.php
//  List unit images (Multi-Tenant Safe)
// ============================================================

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../_core/db.php';
require_once __DIR__ . '/../../_core/response.php';
require_once __DIR__ . '/../../_core/auth-check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    fail('Method not allowed.', 405);
}

$unit_id = isset($_GET['unit_id']) ? (int)$_GET['unit_id'] : null;

if (!$unit_id) {
    fail('Unit ID is required.', 400);
}

$db = getDB();
$company_id = $currentUser['company_id'];

try {

    // ─────────────────────────────
    // 1. VERIFY UNIT (tenant safe)
    // ─────────────────────────────
    $verify = $db->prepare("
        SELECT id 
        FROM units 
        WHERE id = ?
          AND company_id = ?
          AND deleted_at IS NULL
        LIMIT 1
    ");

    $verify->execute([$unit_id, $company_id]);

    if (!$verify->fetch()) {
        fail('Unit not found or access denied.', 404);
    }

    // ─────────────────────────────
    // 2. GET IMAGES
    // ─────────────────────────────
    $stmt = $db->prepare("
        SELECT 
            id,
            image_path,
            is_main,
            sort_order,
            uploaded_at
        FROM unit_images
        WHERE unit_id = ?
          AND company_id = ?
        ORDER BY is_main DESC, sort_order ASC, id ASC
    ");

    $stmt->execute([$unit_id, $company_id]);

    $images = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ─────────────────────────────
    // 3. NORMALIZE URLS (IMPORTANT)
    // ─────────────────────────────
    foreach ($images as &$img) {

        if (!empty($img['image_path'])) {

            if (!str_starts_with($img['image_path'], 'http')) {

                $base = rtrim($config['base_url'] ?? '', '/');

                $path = ltrim($img['image_path'], '/');

                $img['image_url'] = $base . '/' . $path;
            } else {
                $img['image_url'] = $img['image_path'];
            }
        } else {
            $img['image_url'] = null;
        }
    }

    ok([
        'images' => $images
    ]);

} catch (Exception $e) {
    error_log('List images error: ' . $e->getMessage());
    fail('Failed to fetch images.', 500);
}