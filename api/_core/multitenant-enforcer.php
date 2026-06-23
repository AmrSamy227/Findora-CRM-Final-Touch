<?php

function enforceTenantIsolation($resource, $idField = 'company_id', $expectedCompanyId = null) {
    global $currentUser;

    if (!isset($currentUser)) {
        fail('Unauthorized.', 401);
    }

    $expectedCompanyId = $expectedCompanyId ?? $currentUser['company_id'];

    if (!$resource || !isset($resource[$idField])) {
        fail('Resource not found.', 404);
    }

    $resourceCompanyId = (int) $resource[$idField];

    if ($resourceCompanyId !== (int) $expectedCompanyId) {

        error_log("TENANT ISOLATION BREACH ATTEMPTED: User {$currentUser['id']} tried to access resource from company {$resourceCompanyId}");
        fail('Access denied.', 403);
    }

    return true;
}

function getCompanyRecords($db, $tableName, $company_id, $limit = 50, $offset = 0) {

    $stmt = $db->prepare("
        SELECT * FROM {$tableName}
        WHERE company_id = ?
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$company_id, $limit, $offset]);
    return $stmt->fetchAll();
}

function verifyUserRole($userId, $allowedRoles, $db, $companyId) {
    if (!is_array($allowedRoles)) {
        $allowedRoles = [$allowedRoles];
    }

    $placeholders = implode(',', array_fill(0, count($allowedRoles), '?'));

    $stmt = $db->prepare("
        SELECT id, role FROM users
        WHERE id = ? AND company_id = ? AND role IN ({$placeholders})
        LIMIT 1
    ");

    $params = array_merge([$userId, $companyId], $allowedRoles);
    $stmt->execute($params);

    return (bool) $stmt->fetch();
}

function canHRManageUser($targetUserId, $requesterUserId, $companyId, $db) {

    $requesterStmt = $db->prepare("SELECT role FROM users WHERE id = ? AND company_id = ? LIMIT 1");
    $requesterStmt->execute([$requesterUserId, $companyId]);
    $requester = $requesterStmt->fetch();

    if (!$requester || $requester['role'] !== 'hr') {
        return false;
    }

    $targetStmt = $db->prepare("SELECT role FROM users WHERE id = ? AND company_id = ? LIMIT 1");
    $targetStmt->execute([$targetUserId, $companyId]);
    $target = $targetStmt->fetch();

    if (!$target || $target['role'] !== 'agent') {
        return false;
    }

    return true;
}

function enforceRole($requiredRoles) {
    global $currentUser;

    if (!isset($currentUser)) {
        fail('Unauthorized.', 401);
    }

    if (!is_array($requiredRoles)) {
        $requiredRoles = [$requiredRoles];
    }

    if (!in_array($currentUser['role'], $requiredRoles, true)) {
        fail('Insufficient permissions. Your role cannot perform this action.', 403);
    }
}

function isValidAgentType($role, $agentType) {
    if ($role === 'agent') {
        return in_array($agentType, ['junior', 'senior'], true);
    }

    return $agentType === null;
}

function logCompanyAudit($companyId, $userId, $action, $description, $ipAddress, $db) {
    try {
        $stmt = $db->prepare("
            INSERT INTO activity_logs (company_id, user_id, action, description, ip_address, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $companyId,
            $userId,
            $action,
            $description,
            $ipAddress
        ]);
    } catch (Exception $e) {
        error_log("Audit log error: " . $e->getMessage());

    }
}
