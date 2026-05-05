<?php
// ============================================================
//  POST /api/projects/upload-cover.php
//  Upload project cover image (Admin only)
// ============================================================

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/roles.php';
require_once __DIR__ . '/../_core/upload-helper.php';
require_once __DIR__ . '/../_core/validators.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Method not allowed.', 405);
}

requireRole(['admin']);

$projectId = validatePositiveInt($_POST['project_id'] ?? null);
if (!$projectId) {
    fail('Project ID is required.', 400);
}

if (empty($_FILES['cover_image'])) {
    fail('No file uploaded.', 400);
}

$db = getDB();

try {
    // Verify project exists
    $checkStmt = $db->prepare(
        "SELECT id, cover_image_path FROM projects WHERE id = ?"
    );
    $checkStmt->execute([$projectId]);
    $project = $checkStmt->fetch();

    if (!$project) {
        fail('Project not found.', 404);
    }

    // Upload new image
    $imagePath = validateAndUpload(
        $_FILES['cover_image'],
        'projects',
        MIME_IMAGES,
        UPLOAD_10MB
    );

    // Delete old image if exists
    if ($project['cover_image_path']) {
        $oldPath = UPLOADS_DIR . '/' . $project['cover_image_path'];
        if (file_exists($oldPath)) {
            unlink($oldPath);
        }
    }

    // Update project
    $stmt = $db->prepare(
        "UPDATE projects SET cover_image_path = ? WHERE id = ?"
    );
    $stmt->execute([$imagePath, $projectId]);

    ok([
        'id'              => $projectId,
        'cover_image_path' => $imagePath,
    ], 'Cover image uploaded', 200);

} catch (Exception $e) {
    error_log('Cover upload error: ' . $e->getMessage());
    fail('Failed to upload cover image.', 500);
}
