<?php
// ============================================================
//  GET /api/units/index.php
//  List units (Admin: all | Agent: assigned only)
// ============================================================

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/validators.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    fail('Method not allowed.', 405);
}

$db = getDB();

// Pagination
$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = min(50, (int) ($_GET['limit'] ?? 10));
$offset = ($page - 1) * $limit;

// Filters
$projectId = validatePositiveInt($_GET['project_id'] ?? null);
$status = $_GET['status'] ?? null;

try {
    // Build query with parameters
    $params = [];
    $whereConditions = ["u.deleted_at IS NULL"];

    if ($projectId) {
        $whereConditions[] = "u.project_id = ?";
        $params[] = $projectId;
    }

    // Agents only see their assigned units
    if ($currentUser['role'] === 'agent') {
        $whereConditions[] = "u.assigned_agent_id = ?";
        $params[] = $currentUser['id'];
    }

    // Filter by status if provided
    if ($status && validateEnum($status, ['available', 'pending', 'sold'])) {
        $whereConditions[] = "u.status = ?";
        $params[] = $status;
    }

    $whereClause = "WHERE " . implode(" AND ", $whereConditions);

    // Get total count
    $countQuery = "SELECT COUNT(*) as total FROM units u " . $whereClause;
    $countStmt = $db->prepare($countQuery);
    $countStmt->execute($params);
    $totalCount = (int) $countStmt->fetch()['total'];

    // Get units with project info
    $query = "SELECT
        u.id,
        u.project_id,
        u.name,
        u.type,
        u.price,
        u.area_sqm,
        u.rooms,
        u.bathrooms,
        u.floor,
        u.status,
        u.payment_plan,
        u.delivery_date,
        u.assigned_agent_id,
        p.name as project_name,
        p.location as project_location,
        e.name as agent_name,
        u.created_at
     FROM units u
     LEFT JOIN projects p ON p.id = u.project_id
     LEFT JOIN employees e ON e.id = u.assigned_agent_id
     " . $whereClause . "
     ORDER BY u.updated_at DESC
     LIMIT ? OFFSET ?";

    $stmt = $db->prepare($query);
    $stmt->execute(array_merge($params, [$limit, $offset]));
    $units = $stmt->fetchAll();

    // Convert numeric fields
    foreach ($units as &$unit) {
        $unit['price'] = (float) $unit['price'];
        $unit['area_sqm'] = (float) $unit['area_sqm'];
        $unit['rooms'] = (int) $unit['rooms'];
        $unit['bathrooms'] = (int) $unit['bathrooms'];
    }

    ok([
        'units'         => $units,
        'total'         => $totalCount,
        'page'          => $page,
        'limit'         => $limit,
        'total_pages'   => ceil($totalCount / $limit),
    ], 'Units retrieved');

} catch (Exception $e) {
    error_log('Units index error: ' . $e->getMessage());
    fail('Failed to retrieve units.', 500);
}
