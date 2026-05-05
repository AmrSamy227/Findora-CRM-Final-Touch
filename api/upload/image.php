<?php
// ============================================================
//  POST /api/upload/image.php
//  Handles image uploads for projects and units.
//  Saves file to /uploads/{type}/ and returns the path.
// ============================================================

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/roles.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Method not allowed.', 405);
}

requireRole(['admin']);

// Validate file upload
if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    fail('No image uploaded or upload error.');
}

$file     = $_FILES['image'];
$type     = isset($_POST['type']) ? preg_replace('/[^a-z]/', '', strtolower($_POST['type'])) : 'general';
$entityId = isset($_POST['id']) ? (int)$_POST['id'] : null;

// Validate mime type
$allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime  = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mime, $allowedMimes)) {
    fail('Invalid file type. Only JPEG, PNG, GIF, and WebP are allowed.');
}

// Max 10MB
if ($file['size'] > 10 * 1024 * 1024) {
    fail('File too large. Maximum size is 10MB.');
}

// Determine upload directory
$uploadBaseDir = __DIR__ . '/../../uploads/' . $type . '/';
if (!is_dir($uploadBaseDir)) {
    mkdir($uploadBaseDir, 0755, true);
}

// Generate unique filename
$ext      = pathinfo($file['name'], PATHINFO_EXTENSION) ?: 'jpg';
$filename = uniqid($type . '_', true) . '.' . strtolower($ext);
$destPath = $uploadBaseDir . $filename;

if (!move_uploaded_file($file['tmp_name'], $destPath)) {
    fail('Failed to save uploaded file.');
}

// Relative path to store in DB
$relativePath = 'uploads/' . $type . '/' . $filename;

// Update DB record if entity ID provided
if ($entityId) {
    $db = getDB();

    if ($type === 'project') {
        // Get old image to delete only for active projects
        $old = $db->prepare("SELECT cover_image_path FROM projects WHERE id = ? AND deleted_at IS NULL");
        $old->execute([$entityId]);
        $oldPath = $old->fetchColumn();

        $stmt = $db->prepare("UPDATE projects SET cover_image_path = ?, updated_at = NOW() WHERE id = ? AND deleted_at IS NULL");
        $stmt->execute([$relativePath, $entityId]);
        if ($stmt->rowCount() === 0) {
            fail('Project not found or already deleted.', 404);
        }

        // Delete old file if it exists locally
        if ($oldPath && file_exists(__DIR__ . '/../../' . $oldPath)) {
            @unlink(__DIR__ . '/../../' . $oldPath);
        }
    } elseif ($type === 'unit') {
        // Ensure cover_image_path column exists (graceful)
        try {
            $old = $db->prepare("SELECT cover_image_path FROM units WHERE id = ?");
            $old->execute([$entityId]);
            $oldPath = $old->fetchColumn();

            $stmt = $db->prepare("UPDATE units SET cover_image_path = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$relativePath, $entityId]);

            if ($oldPath && file_exists(__DIR__ . '/../../' . $oldPath)) {
                @unlink(__DIR__ . '/../../' . $oldPath);
            }
        } catch (Exception $e) {
            // Column may not exist yet; still return the path
        }
    }
}

ok([
    'path'     => $relativePath,
    'filename' => $filename,
    'url'      => '/' . ltrim($relativePath, '/'),
]);