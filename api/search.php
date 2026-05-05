<?php
// ============================================================
//  GET /api/search.php
//  Search projects and units across the CRM.
//  Admin + Agent read-only access.
// ============================================================

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/_core/db.php';
require_once __DIR__ . '/_core/response.php';
require_once __DIR__ . '/_core/auth-check.php';
require_once __DIR__ . '/_core/roles.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    fail('Method not allowed.', 405);
}

requireRole(['admin', 'agent']);

$db = getDB();

$q = trim($_GET['q'] ?? '');
$location = trim($_GET['location'] ?? '');
$type = trim($_GET['type'] ?? '');
$status = trim($_GET['status'] ?? '');
$minPrice = isset($_GET['minPrice']) ? (float)$_GET['minPrice'] : null;
$maxPrice = isset($_GET['maxPrice']) ? (float)$_GET['maxPrice'] : null;
$minArea = isset($_GET['minArea']) ? (float)$_GET['minArea'] : null;
$maxArea = isset($_GET['maxArea']) ? (float)$_GET['maxArea'] : null;
$rooms = isset($_GET['rooms']) ? (int)$_GET['rooms'] : null;
$payment = trim($_GET['payment'] ?? '');
$delivery = trim($_GET['delivery'] ?? '');

$projectConditions = [];
$projectParams = [];
$unitConditions = ["u.deleted_at IS NULL"];
$unitParams = [];

if ($q !== '') {
    $projectConditions[] = "(p.name LIKE :q OR p.location LIKE :q OR p.description LIKE :q)";
    $unitConditions[] = "(u.name LIKE :q OR u.type LIKE :q OR p.name LIKE :q OR p.location LIKE :q)";
    $projectParams[':q'] = "%$q%";
    $unitParams[':q'] = "%$q%";
}

if ($location !== '') {
    $projectConditions[] = "p.location LIKE :location";
    $unitConditions[] = "p.location LIKE :location";
    $projectParams[':location'] = "%$location%";
    $unitParams[':location'] = "%$location%";
}

if ($type !== '') {
    $unitConditions[] = "u.type = :type";
    $unitParams[':type'] = $type;
}

if ($status !== '') {
    $unitConditions[] = "u.status = :status";
    $unitParams[':status'] = $status;
}

if ($payment !== '') {
    $unitConditions[] = "u.payment_plan = :payment";
    $unitParams[':payment'] = $payment;
}

if ($delivery !== '') {
    $unitConditions[] = "u.delivery_date = :delivery";
    $unitParams[':delivery'] = $delivery;
}

if ($minPrice !== null) {
    $unitConditions[] = "u.price >= :minPrice";
    $unitParams[':minPrice'] = $minPrice;
}

if ($maxPrice !== null) {
    $unitConditions[] = "u.price <= :maxPrice";
    $unitParams[':maxPrice'] = $maxPrice;
}

if ($minArea !== null) {
    $unitConditions[] = "u.area_sqm >= :minArea";
    $unitParams[':minArea'] = $minArea;
}

if ($maxArea !== null) {
    $unitConditions[] = "u.area_sqm <= :maxArea";
    $unitParams[':maxArea'] = $maxArea;
}

if ($rooms !== null && $rooms > 0) {
    $unitConditions[] = "u.rooms = :rooms";
    $unitParams[':rooms'] = $rooms;
}

try {
    $projectSql = "SELECT p.id, p.name, p.location, p.description, p.cover_image_path, p.created_at, p.updated_at";
    $projectSql .= " FROM projects p";
    if (!empty($projectConditions)) {
        $projectSql .= " WHERE " . implode(' AND ', $projectConditions);
    }
    $projectSql .= " ORDER BY p.created_at DESC";

    $projectStmt = $db->prepare($projectSql);
    $projectStmt->execute($projectParams);
    $projects = $projectStmt->fetchAll();

    $unitSql = "SELECT u.id, u.project_id, u.name, u.type, u.price, u.area_sqm, u.rooms, u.bathrooms, u.floor, u.status, u.payment_plan, u.delivery_date, u.description, u.cover_image_path, p.name AS project_name, p.location AS project_location";
    $unitSql .= " FROM units u JOIN projects p ON p.id = u.project_id";
    $unitSql .= " WHERE " . implode(' AND ', $unitConditions);
    $unitSql .= " ORDER BY u.created_at DESC";

    $unitStmt = $db->prepare($unitSql);
    $unitStmt->execute($unitParams);
    $units = $unitStmt->fetchAll();

    ok([
        'projects' => $projects,
        'units' => $units,
    ], 'Search results retrieved successfully.');
} catch (Exception $e) {
    error_log('search.php error: ' . $e->getMessage());
    fail('Failed to search database.', 500);
}
