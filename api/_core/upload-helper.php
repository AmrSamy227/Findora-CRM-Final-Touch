<?php

require_once __DIR__ . '/response.php';
require_once __DIR__ . '/../../config.php';

function validateAndUpload(
    array  $file,
    string $subfolder,
    array  $allowedMimes,
    int    $maxBytes
): string {

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorMessages = [
            UPLOAD_ERR_INI_SIZE   => 'File exceeds server upload limit.',
            UPLOAD_ERR_FORM_SIZE  => 'File exceeds form size limit.',
            UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE    => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION  => 'Upload blocked by PHP extension.',
        ];
        fail($errorMessages[$file['error']] ?? 'Unknown upload error.', 422);
    }

    if ($file['size'] > $maxBytes) {
        $maxMB = round($maxBytes / 1_048_576, 1);
        fail("File too large. Maximum allowed size is {$maxMB} MB.", 422);
    }

    $detectedMime = mime_content_type($file['tmp_name']);
    if (!in_array($detectedMime, $allowedMimes, true)) {
        fail(
            'Invalid file type. Allowed: ' . implode(', ', $allowedMimes) . '. '
            . "Detected: {$detectedMime}.",
            422
        );
    }

    $destDir = UPLOADS_DIR . '/' . trim($subfolder, '/');
    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }

    $originalName = basename($file['name']);

    $safeName     = preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);
    $uniqueName   = uniqid('', true) . '_' . $safeName;
    $destPath     = $destDir . '/' . $uniqueName;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        error_log("Upload failed: could not move {$file['tmp_name']} to {$destPath}");
        fail('Failed to save uploaded file. Please try again.', 500);
    }

    return 'uploads/' . trim($subfolder, '/') . '/' . $uniqueName;
}

const UPLOAD_5MB  = 5 * 1024 * 1024;
const UPLOAD_2MB  = 2 * 1024 * 1024;
const UPLOAD_10MB = 10 * 1024 * 1024;

const MIME_IMAGES      = ['image/jpeg', 'image/png', 'image/webp'];
const MIME_IMAGES_ONLY = ['image/jpeg', 'image/png'];              
const MIME_DOCS        = ['application/pdf', 'image/jpeg', 'image/png'];
