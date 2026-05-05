<?php
// ============================================================
//  GET /api/units/get.php?id={unit_id}
//  Returns a single unit with images (Multi-Tenant Safe)
// ============================================================

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/auth-check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    fail('Method not allowed.', 405);
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if (!$id) {
    fail('Unit ID is required.', 400);
}

$db = getDB();

try {

    $company_id = $currentUser['company_id'];

    // ─────────────────────────────────────────────
    // 1. GET UNIT
    // ─────────────────────────────────────────────
    $stmt = $db->prepare("
        SELECT
            u.id,
            u.company_id,
            u.project_id,
            u.name,
            u.type,
            u.area_sqm,
            u.rooms,
            u.bathrooms,
            u.floor,
            u.price,
            u.payment_plan,
            u.delivery_date,
            u.status,
            u.description,
            u.created_at,
            u.updated_at,
            u.assigned_agent_id,
            p.name AS project_name,
            d.id AS active_deal_id,
            ag.name AS assigned_agent_name,
            ag.avatar_path AS assigned_agent_avatar
        FROM units u
        LEFT JOIN projects p ON p.id = u.project_id
        LEFT JOIN deals d ON d.property_id = u.id AND d.status = 'open'
        LEFT JOIN users ag ON ag.id = u.assigned_agent_id
        WHERE u.id = ?
          AND u.company_id = ?
          AND u.deleted_at IS NULL
        LIMIT 1
    ");

    $stmt->execute([$id, $company_id]);
    $unit = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$unit) {
        fail('Unit not found or access denied.', 404);
    }

    // ─────────────────────────────────────────────
    // 2. GET IMAGES (SOURCE OF TRUTH)
    // ─────────────────────────────────────────────
    $imgStmt = $db->prepare("
        SELECT 
            id,
            image_path,
            is_main,
            sort_order
        FROM unit_images
        WHERE unit_id = ?
          AND company_id = ?
        ORDER BY is_main DESC, sort_order ASC, id ASC
    ");

    $imgStmt->execute([$id, $company_id]);
    $images = $imgStmt->fetchAll(PDO::FETCH_ASSOC);

    // ─────────────────────────────────────────────
    // 3. ATTACH IMAGES
    // ─────────────────────────────────────────────
    $unit['images'] = $images;

    // ─────────────────────────────────────────────
    // 4. DEFINE COVER IMAGE (MAIN IMAGE LOGIC)
    // ─────────────────────────────────────────────
    $mainImage = null;

    foreach ($images as $img) {
        if ((int)$img['is_main'] === 1) {
            $mainImage = $img['image_path'];
            break;
        }
    }

    // fallback if no main image
    if (!$mainImage && count($images) > 0) {
        $mainImage = $images[0]['image_path'];
    }

    $unit['cover_image_path'] = $mainImage;

    // ─────────────────────────────────────────────
    // 5. BACKWARD COMPATIBILITY (for old UI)
    // ─────────────────────────────────────────────
    $unit['gallery'] = $images;

    ok($unit);

} catch (Exception $e) {
    error_log('Unit get error: ' . $e->getMessage());
    fail('Failed to fetch unit details.', 500);
}