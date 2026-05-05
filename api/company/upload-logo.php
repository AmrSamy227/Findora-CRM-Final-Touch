<?php
/**
 * Upload Company Logo
 * POST /api/company/upload-logo.php
 *
 * Uploads company logo image and returns a full URL
 * Admin only
 */

// Load config FIRST
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/tenant.php';
require_once __DIR__ . '/../_core/roles.php';
require_once __DIR__ . '/../_core/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Method not allowed.', 405);
}

// Admin only
requireRole(['admin']);

// CSRF check
validateToken();

try {
    $db = getDB();
    $company_id = requireCompany();

    // Check file upload
    if (!isset($_FILES['logo']) || $_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
        $uploadError = $_FILES['logo']['error'] ?? 'no file';
        fail('No file uploaded or upload error: ' . $uploadError, 400);
    }

    $file = $_FILES['logo'];

    // Validate file type via MIME
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);

    if (!in_array($mimeType, $allowedTypes, true)) {
        fail('Invalid file type. Allowed: JPEG, PNG, GIF, WebP', 400);
    }

    // Validate file size (max 5MB)
    $maxSize = 5 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        fail('File too large. Maximum size: 5MB', 400);
    }

    // Create upload directory
    $uploadDir = __DIR__ . '/../../uploads/logos/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Generate unique filename (no match expression — compatible with PHP 7+)
    $extensionMap = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];
    $extension    = $extensionMap[$mimeType] ?? 'jpg';
    $filename     = 'company_' . $company_id . '_' . time() . '.' . $extension;
    $filepath     = $uploadDir . $filename;
    $relativePath = 'uploads/logos/' . $filename;   // stored in DB (relative)

    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        fail('Failed to save file on server', 500);
    }

    // Get old logo to delete after saving new one
    $oldLogoStmt = $db->prepare("SELECT logo_path FROM companies WHERE id = ? LIMIT 1");
    $oldLogoStmt->execute([$company_id]);
    $oldRow      = $oldLogoStmt->fetch();
    $oldLogoPath = $oldRow['logo_path'] ?? null;

    // Update database with new relative path
    $updateStmt = $db->prepare(
        "UPDATE companies SET logo_path = ?, updated_at = NOW() WHERE id = ?"
    );
    $updateStmt->execute([$relativePath, $company_id]);

    // Delete old logo file (after DB update succeeds)
    if ($oldLogoPath) {
        $oldFilePath = __DIR__ . '/../../' . ltrim($oldLogoPath, '/');
        if (file_exists($oldFilePath)) {
            unlink($oldFilePath);
        }
    }

    // Return both the relative path (for DB reference) and the full URL (for immediate display)
    $logoUrl = APP_URL . '/' . $relativePath;

    ok([
        'logo_path' => $relativePath,
        'logo_url'  => $logoUrl,
    ], 'Logo uploaded successfully.');

} catch (Exception $e) {
    error_log('Logo upload error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    fail('Server error', 500);
}