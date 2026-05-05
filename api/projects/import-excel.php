<?php
// ============================================================
//  POST /api/projects/import-excel.php
//  Import projects and units from Excel file (Admin only)
// ============================================================

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/roles.php';
require_once __DIR__ . '/../_core/validators.php';
require_once __DIR__ . '/../_core/excel-helper.php';
require_once __DIR__ . '/../_core/upload-helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Method not allowed.', 405);
}

requireRole(['admin']);

if (empty($_FILES['file'])) {
    fail('No file uploaded.', 400);
}

// Validate file is .xlsx only
$file = $_FILES['file'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    fail('File upload error.', 400);
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if ($mimeType !== 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet') {
    fail('Only .xlsx files are allowed.', 422);
}

if ($file['size'] > 10 * 1024 * 1024) {
    fail('File is too large (max 10 MB).', 422);
}

$db = getDB();
$createdProjects = 0;
$createdUnits = 0;
$errors = [];

try {
    // Parse Excel file
    $parseResult = parseExcelFile($file['tmp_name']);

    if (!$parseResult['success']) {
        fail($parseResult['error'], 422);
    }

    $rows = $parseResult['data'];
    if (empty($rows)) {
        fail('No data found in Excel file.', 422);
    }

    // Group by project
    $projectMap = [];
    foreach ($rows as $idx => $row) {
        $mapped = mapExcelColumns($row);

        // Validate required fields
        if (empty($mapped['project_name'])) {
            $errors[] = "Row " . ($idx + 2) . ": Missing project name";
            continue;
        }

        if (empty($mapped['unit_name'])) {
            $errors[] = "Row " . ($idx + 2) . ": Missing unit name";
            continue;
        }

        if (empty($mapped['status'])) {
            $errors[] = "Row " . ($idx + 2) . ": Missing status";
            continue;
        }

        if (!validateEnum($mapped['status'], ['available', 'pending', 'sold'])) {
            $errors[] = "Row " . ($idx + 2) . ": Invalid status '{$mapped['status']}'";
            continue;
        }

        if (empty($mapped['price'])) {
            $errors[] = "Row " . ($idx + 2) . ": Missing price";
            continue;
        }

        $price = validatePrice($mapped['price']);
        if ($price === null) {
            $errors[] = "Row " . ($idx + 2) . ": Invalid price '{$mapped['price']}'";
            continue;
        }

        // Normalize area
        $area = (float) (preg_replace('/[^0-9.]/', '', $mapped['area_sqm'] ?? '0') ?: '0');

        // Group by project
        $projectName = trim($mapped['project_name']);
        if (!isset($projectMap[$projectName])) {
            $projectMap[$projectName] = [
                'name'        => $projectName,
                'location'    => $mapped['location'] ?? '',
                'description' => $mapped['description'] ?? '',
                'units'       => [],
            ];
        }

        $projectMap[$projectName]['units'][] = [
            'name'          => trim($mapped['unit_name']),
            'type'          => strtolower($mapped['type'] ?? 'apartment'),
            'price'         => $price,
            'area_sqm'      => $area,
            'rooms'         => (int) ($mapped['rooms'] ?? 1),
            'bathrooms'     => (int) ($mapped['bathrooms'] ?? 1),
            'floor'         => $mapped['floor'] !== null && $mapped['floor'] !== '' ? (int) $mapped['floor'] : null,
            'status'        => $mapped['status'],
            'payment_plan'  => $mapped['payment_plan'] ?? null,
            'delivery_date' => $mapped['delivery_date'] ?? null,
        ];
    }

    // Insert projects and units
    $db->beginTransaction();

    foreach ($projectMap as $projectData) {
        // Check if project exists (by name)
        $existingStmt = $db->prepare(
            "SELECT id FROM projects WHERE name = ? LIMIT 1"
        );
        $existingStmt->execute([$projectData['name']]);
        $existing = $existingStmt->fetch();

        if ($existing) {
            $projectId = $existing['id'];
        } else {
            // Create project
            $createStmt = $db->prepare(
                "INSERT INTO projects (name, location, description, created_by, created_at, updated_at)
                 VALUES (?, ?, ?, ?, NOW(), NOW())"
            );
            $createStmt->execute([
                $projectData['name'],
                $projectData['location'],
                $projectData['description'] ?: null,
                $currentUser['id'],
            ]);
            $projectId = (int) $db->lastInsertId();
            $createdProjects++;
        }

        // Insert units for this project
        foreach ($projectData['units'] as $unitData) {
            $unitStmt = $db->prepare(
                "INSERT INTO units (project_id, name, type, price, area_sqm, rooms, bathrooms, floor, status, payment_plan, delivery_date, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())"
            );

            $unitType = $unitData['type'];
            if (!validateEnum($unitType, ['apartment', 'villa', 'studio', 'penthouse', 'office', 'shop'])) {
                $unitType = 'apartment';
            }

            $unitStmt->execute([
                $projectId,
                $unitData['name'],
                $unitType,
                $unitData['price'],
                $unitData['area_sqm'],
                $unitData['rooms'],
                $unitData['bathrooms'],
                $unitData['floor'],
                $unitData['status'],
                $unitData['payment_plan'],
                $unitData['delivery_date'],
            ]);

            $createdUnits++;
        }
    }

    $db->commit();

    ok([
        'created_projects' => $createdProjects,
        'created_units'    => $createdUnits,
        'errors'           => $errors,
        'total_rows'       => count($rows),
    ], 'Excel import completed', 200);

} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    error_log('Excel import error: ' . $e->getMessage());
    fail('Failed to import Excel file.', 500);
}
