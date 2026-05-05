<?php
/**
 * Multi-Tenant Helper Functions
 * Common utilities for multi-tenant implementation
 */

require_once __DIR__ . '/db.php';

/**
 * Get agent ID for user
 */
function getAgentIdForUser($user_id, $db = null) {
    if (!$db) {
        $db = getDB();
    }

    $stmt = $db->prepare('
        SELECT id FROM employees 
        WHERE user_id = ? 
        LIMIT 1
    ');
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    return $result ? $result['id'] : null;
}

/**
 * Get company by ID
 */
function getCompanyById($company_id, $db = null) {
    if (!$db) {
        $db = getDB();
    }

    $stmt = $db->prepare('
        SELECT * FROM companies 
        WHERE id = ? 
        LIMIT 1
    ');
    $stmt->execute([$company_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Check if user belongs to company
 */
function userBelongsToCompany($user_id, $company_id, $db = null) {
    if (!$db) {
        $db = getDB();
    }

    $stmt = $db->prepare('
        SELECT COUNT(*) as count FROM users 
        WHERE id = ? AND company_id = ?
    ');
    $stmt->execute([$user_id, $company_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    return $result['count'] > 0;
}

/**
 * Get resource count for company
 */
function getCompanyResourceCount($company_id, $resource_type, $db = null) {
    if (!$db) {
        $db = getDB();
    }

    $valid_types = [
        'users' => 'SELECT COUNT(*) FROM users WHERE company_id = ?',
        'projects' => 'SELECT COUNT(*) FROM projects WHERE company_id = ? AND deleted_at IS NULL',
        'units' => 'SELECT COUNT(*) FROM units WHERE company_id = ? AND deleted_at IS NULL',
        'clients' => 'SELECT COUNT(*) FROM clients WHERE company_id = ? AND deleted_at IS NULL',
        'customers' => 'SELECT COUNT(*) FROM customers WHERE company_id = ? AND deleted_at IS NULL',
        'employees' => 'SELECT COUNT(*) FROM employees WHERE company_id = ? AND deleted_at IS NULL',
        'deals' => 'SELECT COUNT(*) FROM deals WHERE company_id = ? AND deleted_at IS NULL',
    ];

    if (!isset($valid_types[$resource_type])) {
        return 0;
    }

    $stmt = $db->prepare($valid_types[$resource_type]);
    $stmt->execute([$company_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    return (int)reset($result);
}

/**
 * Get company subscription info
 */
function getCompanySubscription($company_id, $db = null) {
    if (!$db) {
        $db = getDB();
    }

    $stmt = $db->prepare('
        SELECT 
            s.id, s.company_id, s.plan_id, s.start_date, s.end_date, s.status,
            p.name as plan_name, p.price, p.max_users, p.max_projects
        FROM subscriptions s
        JOIN subscription_plans p ON s.plan_id = p.id
        WHERE s.company_id = ? AND s.status = "active"
        ORDER BY s.created_at DESC
        LIMIT 1
    ');
    $stmt->execute([$company_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Check if company has reached user limit
 */
function hasReachedUserLimit($company_id, $db = null) {
    if (!$db) {
        $db = getDB();
    }

    $subscription = getCompanySubscription($company_id, $db);
    if (!$subscription) {
        return true; // No subscription = limit reached
    }

    $user_count = getCompanyResourceCount($company_id, 'users', $db);
    return $user_count >= $subscription['max_users'];
}

/**
 * Check if company has reached project limit
 */
function hasReachedProjectLimit($company_id, $db = null) {
    if (!$db) {
        $db = getDB();
    }

    $subscription = getCompanySubscription($company_id, $db);
    if (!$subscription) {
        return true; // No subscription = limit reached
    }

    $project_count = getCompanyResourceCount($company_id, 'projects', $db);
    return $project_count >= $subscription['max_projects'];
}

/**
 * Get company dashboard stats
 */
function getCompanyDashboardStats($company_id, $db = null) {
    if (!$db) {
        $db = getDB();
    }

    $stats = [
        'users' => getCompanyResourceCount($company_id, 'users', $db),
        'projects' => getCompanyResourceCount($company_id, 'projects', $db),
        'units' => getCompanyResourceCount($company_id, 'units', $db),
        'clients' => getCompanyResourceCount($company_id, 'clients', $db),
        'customers' => getCompanyResourceCount($company_id, 'customers', $db),
        'employees' => getCompanyResourceCount($company_id, 'employees', $db),
        'deals' => getCompanyResourceCount($company_id, 'deals', $db),
    ];

    // Get total revenue
    $stmt = $db->prepare('
        SELECT SUM(amount) as total_revenue 
        FROM deals 
        WHERE company_id = ? AND status = "active" AND deleted_at IS NULL
    ');
    $stmt->execute([$company_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['total_revenue'] = (float)($result['total_revenue'] ?? 0);

    // Get commission
    $stmt = $db->prepare('
        SELECT SUM(commission_amount) as total_commission 
        FROM deals 
        WHERE company_id = ? AND status = "active" AND deleted_at IS NULL
    ');
    $stmt->execute([$company_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['total_commission'] = (float)($result['total_commission'] ?? 0);

    return $stats;
}

/**
 * Check if resource belongs to company
 */
function resourceBelongsToCompany($table, $resource_id, $company_id, $db = null) {
    if (!$db) {
        $db = getDB();
    }

    $valid_tables = [
        'projects', 'units', 'clients', 'customers', 
        'employees', 'deals', 'notifications', 'calendar_events'
    ];

    if (!in_array($table, $valid_tables)) {
        return false;
    }

    $stmt = $db->prepare("
        SELECT COUNT(*) as count FROM {$table} 
        WHERE id = ? AND company_id = ?
    ");
    $stmt->execute([$resource_id, $company_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    return $result['count'] > 0;
}

/**
 * Create company audit log
 */
function logCompanyAction($company_id, $user_id, $action, $details = null, $db = null) {
    if (!$db) {
        $db = getDB();
    }

    // Create audit_logs table if needed
    $query = '
        CREATE TABLE IF NOT EXISTS `audit_logs` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `company_id` INT UNSIGNED NOT NULL,
            `user_id` INT UNSIGNED NOT NULL,
            `action` VARCHAR(100) NOT NULL,
            `details` TEXT NULL,
            `ip_address` VARCHAR(45) NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            INDEX `idx_audit_company` (`company_id`),
            INDEX `idx_audit_user` (`user_id`),
            CONSTRAINT `fk_audit_company` FOREIGN KEY (`company_id`)
                REFERENCES `companies` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`)
                REFERENCES `users` (`id`) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ';
    
    try {
        $db->exec($query);
    } catch (Exception $e) {
        // Table might already exist
    }

    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    
    $stmt = $db->prepare('
        INSERT INTO audit_logs (company_id, user_id, action, details, ip_address, created_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ');
    
    return $stmt->execute([$company_id, $user_id, $action, $details, $ip]);
}

/**
 * Sanitize for display
 */
function sanitize($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

/**
 * Format currency
 */
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

/**
 * Get relative date
 */
function getRelativeDate($date) {
    $timestamp = strtotime($date);
    $now = time();
    $diff = $now - $timestamp;

    if ($diff < 60) {
        return 'just now';
    } elseif ($diff < 3600) {
        $minutes = round($diff / 60);
        return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = round($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = round($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return date('M d, Y', $timestamp);
    }
}

/**
 * Generate unique transaction reference
 */
function generateTransactionRef($company_id) {
    return 'TXN-' . $company_id . '-' . time() . '-' . bin2hex(random_bytes(4));
}

/**
 * Generate secure token
 */
function generateSecureToken($length = 32) {
    return bin2hex(random_bytes($length / 2));
}
