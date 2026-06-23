<?php

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/roles.php';
require_once __DIR__ . '/../_core/tenant.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    fail('Method not allowed.', 405);
}

requireRole(['admin', 'agent']);

$company_id = requireCompany();

$projectId = isset($_GET['project_id']) ? (int)$_GET['project_id'] : null;

if (!$projectId) {
    fail('Project ID is required.', 400);
}

$db = getDB();

try {

    $projStmt = $db->prepare("
        SELECT id 
        FROM projects 
        WHERE id = ? 
          AND company_id = ?
          AND deleted_at IS NULL
        LIMIT 1
    ");

    $projStmt->execute([$projectId, $company_id]);

    if (!$projStmt->fetch()) {
        fail('Project not found.', 404);
    }

    $stmt = $db->prepare("
        SELECT 
            id,
            project_id,
            name,
            type,
            price,
            area_sqm,
            rooms,
            bathrooms,
            floor,
            status,
            payment_plan,
            delivery_date,
            assigned_agent_id,
            created_at,
            updated_at
        FROM units
        WHERE project_id = ?
          AND company_id = ?
          AND deleted_at IS NULL
        ORDER BY created_at DESC
    ");

    $stmt->execute([$projectId, $company_id]);
    $units = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($units)) {

        $ids = array_column($units, 'id');

        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $imgStmt = $db->prepare("
            SELECT 
                unit_id,
                image_path,
                is_main,
                sort_order
            FROM unit_images
            WHERE unit_id IN ($placeholders)
              AND company_id = ?
            ORDER BY sort_order ASC
        ");

        $imgStmt->execute(array_merge($ids, [$company_id]));
        $images = $imgStmt->fetchAll(PDO::FETCH_ASSOC);

        $grouped = [];

        foreach ($images as $img) {
            $grouped[$img['unit_id']][] = $img;
        }

        foreach ($units as $i => $unit) {

            $unitImages = $grouped[$unit['id']] ?? [];

            $units[$i]['images'] = $unitImages;

            $mainImage = null;

            foreach ($unitImages as $img) {
                if ((int)$img['is_main'] === 1) {
                    $mainImage = $img['image_path'];
                    break;
                }
            }

            if (!$mainImage && !empty($unitImages)) {
                $mainImage = $unitImages[0]['image_path'];
            }

            $units[$i]['cover_image_path'] = $mainImage;
        }
    }

    ok($units, 'Units retrieved successfully.');

} catch (Exception $e) {
    error_log('Units list error: ' . $e->getMessage());
    fail('Failed to retrieve units.', 500);
}