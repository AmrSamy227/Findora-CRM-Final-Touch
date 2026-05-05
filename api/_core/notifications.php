<?php
// ============================================================
// _core/notifications.php — Notifications Helper
// ============================================================

require_once __DIR__ . '/db.php';

/**
 * Creates a notification in the database.
 * 
 * @param int $company_id The company ID
 * @param string $type e.g. 'deal', 'unit', 'project', 'event', 'system'
 * @param string $title Short title
 * @param string $body Longer description
 * @param int|null $user_id Specific user to notify, or null for all users
 * @param int|null $related_id Related entity ID
 * @param string|null $related_type Related entity type (e.g. 'deal')
 * @return bool
 */
function createNotification($company_id, $type, $title, $body, $user_id = null, $related_id = null, $related_type = null) {
    try {
        $db = getDB();
        $stmt = $db->prepare("
            INSERT INTO notifications 
            (company_id, user_id, type, title, body, is_read, related_id, related_type, created_at)
            VALUES (?, ?, ?, ?, ?, 0, ?, ?, NOW())
        ");
        return $stmt->execute([
            $company_id,
            $user_id,
            $type,
            $title,
            $body,
            $related_id,
            $related_type
        ]);
    } catch (Exception $e) {
        error_log('[NOTIFICATION ERROR] ' . $e->getMessage());
        return false;
    }
}
