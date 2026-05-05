<?php
// ============================================================
//  DELETE /api/projects/delete.php
//  Multi-Tenant Safe (Hard delete restricted by company)
// ============================================================

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/auth-check.php';
require_once __DIR__ . '/../_core/roles.php';
require_once __DIR__ . '/../_core/tenant.php';
require_once __DIR__ . '/../_core/notifications.php';

try {

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'DELETE') {
        fail('Method not allowed', 405);
    }

    requireRole(['admin']);

    $db = getDB();

    $company_id = requireCompany();

    $data = json_decode(file_get_contents('php://input'), true);
    $project_id = !empty($_GET['id']) ? (int) $_GET['id'] : (!empty($data['id']) ? (int) $data['id'] : 0);

    if (!$project_id) {
        fail('Project ID is required', 400);
    }

    // ========================================================
    // VERIFY PROJECT BELONGS TO COMPANY
    // ========================================================
    $checkStmt = $db->prepare("
        SELECT id, name FROM projects 
        WHERE id = ? AND company_id = ?
    ");
    $checkStmt->execute([$project_id, $company_id]);
    $project = $checkStmt->fetch();

    if (!$project) {
        fail('Project not found', 404);
    }

    $db->beginTransaction();

    // ========================================================
    // DELETE UNITS (SCOPED)
    // ========================================================
    $deleteUnitsStmt = $db->prepare("
        DELETE FROM units 
        WHERE project_id = ? AND company_id = ?
    ");
    $deleteUnitsStmt->execute([$project_id, $company_id]);

    // ========================================================
    // DELETE PROJECT (SCOPED)
    // ========================================================
    $deleteProjectStmt = $db->prepare("
        DELETE FROM projects 
        WHERE id = ? AND company_id = ?
    ");
    $deleteProjectStmt->execute([$project_id, $company_id]);

    if ($deleteProjectStmt->rowCount() === 0) {
        $db->rollBack();
        fail('Project not found', 404);
    }

    $db->commit();

    ok([
        'deletedUnits' => $deleteUnitsStmt->rowCount(),
        'deletedProject' => true
    ], 'Project deleted successfully');

    // ── Notification ──
    createNotification(
        $company_id,
        'project',
        'Project Deleted',
        "Project '{$project['name']}' and its units have been removed.",
        null,
        null,
        'project'
    );

} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log('delete.php error: ' . $e->getMessage());
    fail('Server error', 500);
}