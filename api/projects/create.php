<?php
// ============================================================
//  POST /api/projects/create.php
//  Multi-Tenant Safe Version
// ============================================================

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/roles.php';
require_once __DIR__ . '/../_core/tenant.php';
require_once __DIR__ . '/../_core/multitenant-helpers.php';
require_once __DIR__ . '/../_core/notifications.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Method not allowed.', 405);
}

requireRole(['admin']);

$db = getDB();

// ========================================================
// TENANT CONTEXT
// ========================================================
$company_id = requireCompany();
$user_id    = $currentUser['id']; // ✅ FIXED

$data = json_decode(file_get_contents('php://input'), true) ?? [];

// ========================================================
// VALIDATION
// ========================================================
$errors = [];

if (empty($data['name'])) {
    $errors['name'] = 'Project name is required.';
}

if (empty($data['location'])) {
    $errors['location'] = 'Location is required.';
}

if ($errors) {
    fail('Validation failed.', 400, $errors);
}

// ========================================================
// OPTIONAL: SUBSCRIPTION LIMIT CHECK
// ========================================================
if (hasReachedProjectLimit($company_id, $db)) {
    fail('Project limit reached for your subscription.', 403);
}

// ========================================================
// INSERT (TENANT SAFE)
// ========================================================
$stmt = $db->prepare("
    INSERT INTO projects 
        (company_id, name, location, description, cover_image_path, created_by)
    VALUES 
        (:company_id, :name, :location, :description, :cover_image_path, :created_by)
");

$stmt->execute([
    ':company_id'       => $company_id,
    ':name'             => $data['name'],
    ':location'         => $data['location'],
    ':description'      => $data['description'] ?? null,
    ':cover_image_path' => $data['cover_image_path'] ?? null,
    ':created_by'       => $user_id,
]);

$projectId = $db->lastInsertId();

// ========================================================
// FETCH CREATED PROJECT (SCOPED)
// ========================================================
$fetchStmt = $db->prepare("
    SELECT 
        id, company_id, name, location, description, 
        cover_image_path, created_by, created_at, updated_at
    FROM projects
    WHERE id = ?
      AND company_id = ?
");

$fetchStmt->execute([$projectId, $company_id]);
$project = $fetchStmt->fetch();

// ========================================================
// RESPONSE
// ========================================================
// ── Notification ──
createNotification(
    $company_id,
    'project',
    'New Project Created',
    "Project '{$data['name']}' has been created at {$data['location']}.",
    null,
    (int)$projectId,
    'project'
);

ok($project, 'Project created successfully.', 201);