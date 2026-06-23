<?php

require_once __DIR__ . '/db.php';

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
