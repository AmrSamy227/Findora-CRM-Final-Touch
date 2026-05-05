<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/roles.php';
require_once __DIR__ . '/../_core/tenant.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    fail('Method not allowed.', 405);
}

requireRole(['admin','agent']);

$db = getDB();
$company_id = requireCompany();

$projectId = $_GET['id'] ?? null;

// بناء الجزء الخاص بالـ WHERE
$whereClause = "WHERE p.company_id = :comp_id AND p.deleted_at IS NULL";
$params = [':comp_id' => $company_id];

if ($projectId) {
    $whereClause .= " AND p.id = :pid";
    $params[':pid'] = $projectId;
}

$query = "
    SELECT
        p.id, p.name, p.location, p.description, p.cover_image_path,
        p.created_by, p.created_at, p.updated_at,
        COUNT(u.id) AS units_count,
        SUM(CASE WHEN u.status = 'available' THEN 1 ELSE 0 END) AS available_count,
        SUM(CASE WHEN u.status = 'sold' THEN 1 ELSE 0 END) AS sold_count
    FROM projects p
    LEFT JOIN units u 
        ON u.project_id = p.id 
        AND u.deleted_at IS NULL
    $whereClause
    GROUP BY p.id
    ORDER BY p.created_at DESC
";

try {
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $projects = $stmt->fetchAll();

    // نبعت الداتا مباشرة
    ok($projects, 'Projects retrieved successfully.');
} catch (Exception $e) {
    fail('Database error: ' . $e->getMessage());
}