<?php
// ============================================================
//  PUT /api/units/update.php
//  Update unit (Multi-Tenant Safe + unit_images system)
// ============================================================

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/roles.php';
require_once __DIR__ . '/../_core/tenant.php';
require_once __DIR__ . '/../_core/notifications.php';

if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Method not allowed.', 405);
}

requireRole(['admin']);

$db = getDB();
$company_id = requireCompany();

$data = json_decode(file_get_contents('php://input'), true) ?? [];

// ─────────────────────────────
// Validate ID
// ─────────────────────────────
if (empty($data['id'])) {
    fail('Unit ID is required.', 400);
}

$unit_id = (int)$data['id'];

// ─────────────────────────────
// Check unit exists
// ─────────────────────────────
$checkStmt = $db->prepare("
    SELECT id, name, status
    FROM units
    WHERE id = ?
      AND company_id = ?
      AND deleted_at IS NULL
    LIMIT 1
");

$checkStmt->execute([$unit_id, $company_id]);

if (!$checkStmt->fetch()) {
    fail('Unit not found.', 404);
}

// ─────────────────────────────
// Build update fields
// ─────────────────────────────
$updates = [];
$params = [];

function addField(&$updates, &$params, $key, $value) {
    $updates[] = "$key = ?";
    $params[] = $value;
}

// ─────────────────────────────
// Basic fields
// ─────────────────────────────
if (isset($data['name'])) addField($updates, $params, "name", $data['name']);
if (isset($data['type'])) addField($updates, $params, "type", strtolower($data['type']));
if (isset($data['area_sqm'])) addField($updates, $params, "area_sqm", (float)$data['area_sqm']);
if (isset($data['price'])) addField($updates, $params, "price", (float)$data['price']);
if (isset($data['rooms'])) addField($updates, $params, "rooms", (int)$data['rooms']);
if (isset($data['bathrooms'])) addField($updates, $params, "bathrooms", (int)$data['bathrooms']);
if (isset($data['floor'])) addField($updates, $params, "floor", (int)$data['floor']);
if (isset($data['payment_plan'])) addField($updates, $params, "payment_plan", $data['payment_plan']);
if (isset($data['delivery_date'])) addField($updates, $params, "delivery_date", $data['delivery_date']);
if (isset($data['description'])) addField($updates, $params, "description", $data['description']);

// ─────────────────────────────
// Agent
// ─────────────────────────────
if (isset($data['assigned_agent_id'])) {

    if (!empty($data['assigned_agent_id'])) {

        $agentStmt = $db->prepare("
            SELECT id 
            FROM users 
            WHERE id = ?
              AND company_id = ?
            LIMIT 1
        ");

        $agentStmt->execute([
            $data['assigned_agent_id'],
            $company_id
        ]);

        if (!$agentStmt->fetch()) {
            fail('Invalid agent.', 400);
        }

        addField($updates, $params, "assigned_agent_id", (int)$data['assigned_agent_id']);

    } else {
        $updates[] = "assigned_agent_id = NULL";
    }
}

// ─────────────────────────────
// Status
// ─────────────────────────────
if (isset($data['status'])) {

    $status = strtolower(trim($data['status']));

    if (!in_array($status, ['available', 'pending', 'sold'])) {
        fail('Invalid status: ' . $data['status'], 422);
    }

    addField($updates, $params, "status", $status);
}

// ─────────────────────────────
// Execute update
// ─────────────────────────────
if (empty($updates)) {
    fail('No fields to update.', 400);
}

$params[] = $unit_id;
$params[] = $company_id;

$sql = "
    UPDATE units
    SET " . implode(', ', $updates) . ", updated_at = NOW()
    WHERE id = ?
      AND company_id = ?
      AND deleted_at IS NULL
";

$stmt = $db->prepare($sql);
$stmt->execute($params);

// ─────────────────────────────
// GET IMAGES (NEW SYSTEM ONLY)
// ─────────────────────────────
$imgStmt = $db->prepare("
    SELECT id, image_path, is_main, sort_order
    FROM unit_images
    WHERE unit_id = ?
      AND company_id = ?
    ORDER BY is_main DESC, sort_order ASC
");

$imgStmt->execute([$unit_id, $company_id]);
$images = $imgStmt->fetchAll(PDO::FETCH_ASSOC);

// main image
$cover = null;
foreach ($images as $img) {
    if ((int)$img['is_main'] === 1) {
        $cover = $img['image_path'];
        break;
    }
}

if (!$cover && count($images)) {
    $cover = $images[0]['image_path'];
}

// ─────────────────────────────
// FETCH UNIT
// ─────────────────────────────
$fetchStmt = $db->prepare("
    SELECT 
        id,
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
        assigned_agent_id,
        created_at,
        updated_at
    FROM units
    WHERE id = ?
      AND company_id = ?
");

$fetchStmt->execute([$unit_id, $company_id]);
$unit = $fetchStmt->fetch(PDO::FETCH_ASSOC);

// ─────────────────────────────
// RESPONSE FIX
// ─────────────────────────────
$unit['images'] = $images;
$unit['cover_image_path'] = $cover;

// ── Notification ──
$statusChanged = isset($data['status']) && strtolower(trim($data['status'])) !== strtolower($unit['status']);
$notifTitle = $statusChanged ? 'Unit Status Updated' : 'Unit Updated';
$notifBody = "Unit '{$unit['name']}' has been " . ($statusChanged ? "set to " . strtoupper($unit['status']) : "updated") . ".";

createNotification(
    $company_id,
    'unit',
    $notifTitle,
    $notifBody,
    null,
    (int)$unit_id,
    'unit'
);

ok($unit, 'Unit updated successfully');