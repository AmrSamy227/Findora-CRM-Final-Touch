<?php
// ============================================================
//  PUT /api/projects/update.php
//  Multi-Tenant Safe Update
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

$project_id = $data['id'] ?? null;

if (!$project_id) {
    fail('Project ID is required.', 400);
}

// ========================================================
// VERIFY OWNERSHIP
// ========================================================
$checkStmt = $db->prepare("
    SELECT id FROM projects 
    WHERE id = ? AND company_id = ?
");
$checkStmt->execute([$project_id, $company_id]);

if (!$checkStmt->fetch()) {
    fail('Project not found.', 404);
}

// ========================================================
// BUILD UPDATE DYNAMICALLY
// ========================================================
$updates = [];
$params = [];

if (isset($data['name'])) {
    $updates[] = "name = ?";
    $params[] = $data['name'];
}

if (isset($data['location'])) {
    $updates[] = "location = ?";
    $params[] = $data['location'];
}

if (isset($data['description'])) {
    $updates[] = "description = ?";
    $params[] = $data['description'];
}

if (isset($data['cover_image_path'])) {
    $updates[] = "cover_image_path = ?";
    $params[] = $data['cover_image_path'];
}

if (empty($updates)) {
    fail('No fields to update.', 400);
}

// add where params
$params[] = $project_id;
$params[] = $company_id;

$sql = "
    UPDATE projects 
    SET " . implode(', ', $updates) . ", updated_at = NOW()
    WHERE id = ? AND company_id = ?
";

$stmt = $db->prepare($sql);
$stmt->execute($params);

// ========================================================
// FETCH UPDATED PROJECT (SCOPED)
// ========================================================
$fetchStmt = $db->prepare("
    SELECT 
        id, company_id, name, location, description, 
        cover_image_path, created_by, created_at, updated_at
    FROM projects
    WHERE id = ? AND company_id = ?
");

$fetchStmt->execute([$project_id, $company_id]);
$project = $fetchStmt->fetch();

// ── Notification ──
createNotification(
    $company_id,
    'project',
    'Project Updated',
    "Project '{$project['name']}' has been updated.",
    null,
    (int)$project_id,
    'project'
);

ok($project, 'Project updated successfully.');