<?php

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/roles.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    fail('Method not allowed.', 405);
}

requireRole(['admin','agent']);

$db = getDB();

$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = min(50, (int) ($_GET['limit'] ?? 10));
$offset = ($page - 1) * $limit;

try {

    $countStmt = $db->prepare(
        "SELECT COUNT(*) as total
         FROM projects"
    );
    $countStmt->execute();
    $totalCount = (int) $countStmt->fetch()['total'];

    $stmt = $db->prepare(
        "SELECT
            p.id,
            p.name,
            p.location,
            p.description,
            p.cover_image_path,
            COUNT(u.id) as units_count,
            SUM(CASE WHEN u.status = 'available' THEN 1 ELSE 0 END) as available_count,
            SUM(CASE WHEN u.status = 'sold' THEN 1 ELSE 0 END) as sold_count,
            SUM(CASE WHEN u.status = 'pending' THEN 1 ELSE 0 END) as pending_count,
            p.created_at,
            p.updated_at
         FROM projects p
         LEFT JOIN units u ON u.project_id = p.id AND u.deleted_at IS NULL
         GROUP BY p.id
         ORDER BY p.updated_at DESC
         LIMIT ? OFFSET ?"
    );
    $stmt->execute([$limit, $offset]);
    $projects = $stmt->fetchAll();

    foreach ($projects as &$project) {
        $project['units_count'] = (int) ($project['units_count'] ?? 0);
        $project['available_count'] = (int) ($project['available_count'] ?? 0);
        $project['sold_count'] = (int) ($project['sold_count'] ?? 0);
        $project['pending_count'] = (int) ($project['pending_count'] ?? 0);
    }

    ok([
        'projects'      => $projects,
        'total'         => $totalCount,
        'page'          => $page,
        'limit'         => $limit,
        'total_pages'   => ceil($totalCount / $limit),
    ], 'Projects retrieved');

} catch (Exception $e) {
    error_log('Projects index error: ' . $e->getMessage());
    fail('Failed to retrieve projects.', 500);
}
