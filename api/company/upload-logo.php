<?php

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

requireRole(['admin']);

validateToken();

try {
    $db = getDB();
    $company_id = requireCompany();

    if (!isset($_FILES['logo']) || $_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
        $uploadError = $_FILES['logo']['error'] ?? 'no file';
        fail('No file uploaded or upload error: ' . $uploadError, 400);
    }

    $file = $_FILES['logo'];

    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);

    if (!in_array($mimeType, $allowedTypes, true)) {
        fail('Invalid file type. Allowed: JPEG, PNG, GIF, WebP', 400);
    }

    $maxSize = 5 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        fail('File too large. Maximum size: 5MB', 400);
    }

    $uploadDir = __DIR__ . '/../../uploads/logos/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $extensionMap = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];
    $extension    = $extensionMap[$mimeType] ?? 'jpg';
    $filename     = 'company_' . $company_id . '_' . time() . '.' . $extension;
    $filepath     = $uploadDir . $filename;
    $relativePath = 'uploads/logos/' . $filename;   

    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        fail('Failed to save file on server', 500);
    }

    $oldLogoStmt = $db->prepare("SELECT logo_path FROM companies WHERE id = ? LIMIT 1");
    $oldLogoStmt->execute([$company_id]);
    $oldRow      = $oldLogoStmt->fetch();
    $oldLogoPath = $oldRow['logo_path'] ?? null;

    $updateStmt = $db->prepare(
        "UPDATE companies SET logo_path = ?, updated_at = NOW() WHERE id = ?"
    );
    $updateStmt->execute([$relativePath, $company_id]);

    if ($oldLogoPath) {
        $oldFilePath = __DIR__ . '/../../' . ltrim($oldLogoPath, '/');
        if (file_exists($oldFilePath)) {
            unlink($oldFilePath);
        }
    }

    $logoUrl = APP_URL . '/' . $relativePath;

    ok([
        'logo_path' => $relativePath,
        'logo_url'  => $logoUrl,
    ], 'Logo uploaded successfully.');

} catch (Exception $e) {
    error_log('Logo upload error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    fail('Server error', 500);
}