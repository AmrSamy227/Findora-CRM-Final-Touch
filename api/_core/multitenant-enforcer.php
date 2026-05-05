<?php
// ============================================================
//  STRICT MULTI-TENANT ENFORCEMENT MIDDLEWARE
//  Rule: EVERY database query MUST include company_id filter.
//        ZERO exceptions.
// ============================================================

/**
 * Enforce multi-tenant isolation on resource access
 * 
 * Verify that a resource belongs to the current user's company.
 * Throw 403 Forbidden if isolation breach is detected.
 * 
 * @param array $resource   Row from database
 * @param string $idField   Column name in resource containing company_id
 * @param int|null $expectedCompanyId  Company ID to check (defaults to current session)
 * @throws Exception if isolation breach detected
 */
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
        // SECURITY: Log this breach attempt
        error_log("TENANT ISOLATION BREACH ATTEMPTED: User {$currentUser['id']} tried to access resource from company {$resourceCompanyId}");
        fail('Access denied.', 403);
    }
    
    return true;
}

/**
 * Get all records filtered by company_id
 * Used for list endpoints
 * 
 * @param PDO $db
 * @param string $tableName
 * @param int $company_id
 * @param int $limit
 * @param int $offset
 * @return array
 */
function getCompanyRecords($db, $tableName, $company_id, $limit = 50, $offset = 0) {
    // Always filter by company_id
    $stmt = $db->prepare("
        SELECT * FROM {$tableName}
        WHERE company_id = ?
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$company_id, $limit, $offset]);
    return $stmt->fetchAll();
}

/**
 * Verify user belongs to current company AND has proper role for action
 * 
 * @param int $userId
 * @param string|array $allowedRoles
 * @param PDO $db
 * @param int $companyId
 * @return bool
 */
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

/**
 * Check if HR can manage a user
 * HR can only manage agents (not other HRs or admins)
 * 
 * @param int $targetUserId
 * @param int $requesterUserId (HR)
 * @param int $companyId
 * @param PDO $db
 * @return bool
 */
function canHRManageUser($targetUserId, $requesterUserId, $companyId, $db) {
    // Verify requester is HR
    $requesterStmt = $db->prepare("SELECT role FROM users WHERE id = ? AND company_id = ? LIMIT 1");
    $requesterStmt->execute([$requesterUserId, $companyId]);
    $requester = $requesterStmt->fetch();
    
    if (!$requester || $requester['role'] !== 'hr') {
        return false;
    }
    
    // Verify target user is an agent (not admin or hr)
    $targetStmt = $db->prepare("SELECT role FROM users WHERE id = ? AND company_id = ? LIMIT 1");
    $targetStmt->execute([$targetUserId, $companyId]);
    $target = $targetStmt->fetch();
    
    if (!$target || $target['role'] !== 'agent') {
        return false;
    }
    
    return true;
}

/**
 * Enforce role-based access control
 * Call this at the start of any endpoint that requires a specific role
 * 
 * @param string|array $requiredRoles
 * @param int|null $userId (defaults to current user)
 * @return void (throws 403 if role doesn't match)
 */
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

/**
 * Verify agent_type constraint for agents
 * Only agents can have agent_type set
 * 
 * @param string|null $role
 * @param string|null $agentType
 * @return bool
 */
function isValidAgentType($role, $agentType) {
    if ($role === 'agent') {
        return in_array($agentType, ['junior', 'senior'], true);
    }
    
    // Non-agents should not have agent_type
    return $agentType === null;
}

/**
 * Log company action (audit trail)
 * 
 * @param int $companyId
 * @param int|null $userId
 * @param string $action
 * @param string $description
 * @param string $ipAddress
 * @param PDO $db
 */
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
        // Don't fail the request if audit logging fails
    }
}
