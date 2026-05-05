<?php
// ============================================================
//  POST /api/units/create.php
//  Create a new unit (Multi-Tenant Safe)
// ============================================================

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/roles.php';
require_once __DIR__ . '/../_core/tenant.php';
require_once __DIR__ . '/../_core/notifications.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Method not allowed.', 405);
}

requireRole(['admin']);

$company_id = requireCompany();

$data = json_decode(file_get_contents('php://input'), true) ?? [];

// ─────────────────────────────
// Validation
// ─────────────────────────────
$errors = [];

if (empty($data['project_id'])) {
    $errors['project_id'] = 'Project ID is required.';
}

if (empty($data['name'])) {
    $errors['name'] = 'Unit name is required.';
}

if (empty($data['type'])) {
    $errors['type'] = 'Unit type is required.';
}

if ($errors) {
    fail('Validation failed.', 400, $errors);
}

$db = getDB();

// ─────────────────────────────
// Verify project
// ─────────────────────────────
$projStmt = $db->prepare("
    SELECT id 
    FROM projects 
    WHERE id = ? 
      AND company_id = ? 
      AND deleted_at IS NULL
    LIMIT 1
");

$projStmt->execute([
    $data['project_id'],
    $company_id
]);

if (!$projStmt->fetch()) {
    fail('Project not found or not accessible.', 404);
}

// ─────────────────────────────
// Insert unit
// ─────────────────────────────
$stmt = $db->prepare("
    INSERT INTO units 
    (
        company_id,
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
        description,
        assigned_agent_id
    )
    VALUES 
    (
        :company_id,
        :project_id,
        :name,
        :type,
        :price,
        :area_sqm,
        :rooms,
        :bathrooms,
        :floor,
        :status,
        :payment_plan,
        :delivery_date,
        :description,
        :assigned_agent_id
    )
");

$stmt->execute([
    ':company_id'        => $company_id,
    ':project_id'        => $data['project_id'],
    ':name'              => $data['name'],
    ':type'              => strtolower($data['type']),
    ':price'             => (float)($data['price'] ?? 0),
    ':area_sqm'          => (float)($data['area_sqm'] ?? 0),
    ':rooms'             => (int)($data['rooms'] ?? 1),
    ':bathrooms'         => (int)($data['bathrooms'] ?? 1),
    ':floor'             => isset($data['floor']) ? (int)$data['floor'] : null,
    ':status'            => $data['status'] ?? 'available',
    ':payment_plan'      => $data['payment_plan'] ?? null,
    ':delivery_date'     => $data['delivery_date'] ?? null,
    ':description'       => $data['description'] ?? null,
    ':assigned_agent_id' => !empty($data['assigned_agent_id']) ? (int)$data['assigned_agent_id'] : null,
]);

$unitId = $db->lastInsertId();

// ── Notification ──
createNotification(
    $company_id,
    'unit',
    'New Unit Added',
    "Unit '{$data['name']}' has been added to the system.",
    null,
    (int)$unitId,
    'unit'
);

// ─────────────────────────────
// GET IMAGES (NEW SYSTEM)
// ─────────────────────────────
$imgStmt = $db->prepare("
    SELECT id, image_path, is_main
    FROM unit_images
    WHERE unit_id = ?
      AND company_id = ?
    ORDER BY is_main DESC, sort_order ASC
");

$imgStmt->execute([$unitId, $company_id]);
$images = $imgStmt->fetchAll(PDO::FETCH_ASSOC);

// ─────────────────────────────
// BUILD RESPONSE
// ─────────────────────────────
$mainImage = null;

foreach ($images as $img) {
    if ((int)$img['is_main'] === 1) {
        $mainImage = $img['image_path'];
        break;
    }
}

$unit = [
    'id' => (int)$unitId,
    'company_id' => (int)$company_id,
    'project_id' => (int)$data['project_id'],
    'name' => $data['name'],
    'type' => strtolower($data['type']),
    'price' => (float)($data['price'] ?? 0),
    'area_sqm' => (float)($data['area_sqm'] ?? 0),
    'rooms' => (int)($data['rooms'] ?? 1),
    'bathrooms' => (int)($data['bathrooms'] ?? 1),
    'floor' => isset($data['floor']) ? (int)$data['floor'] : null,
    'status' => $data['status'] ?? 'available',
    'payment_plan' => $data['payment_plan'] ?? null,
    'delivery_date' => $data['delivery_date'] ?? null,
    'description' => $data['description'] ?? null,
    'assigned_agent_id' => !empty($data['assigned_agent_id']) ? (int)$data['assigned_agent_id'] : null,
    'created_at' => date('Y-m-d H:i:s'),
    'updated_at' => date('Y-m-d H:i:s'),

    // NEW IMAGE SYSTEM
    'images' => $images,
    'cover_image_path' => $mainImage ?: ($images[0]['image_path'] ?? null)
];

ok($unit, 'Unit created successfully.', 201);