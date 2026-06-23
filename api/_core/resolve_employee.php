<?php

function resolveEmployeeId(PDO $db, int $user_id, int $company_id): ?int
{

    $stmt = $db->prepare("SELECT id FROM employees WHERE user_id = ? AND company_id = ?");
    $stmt->execute([$user_id, $company_id]);
    $emp_id = $stmt->fetchColumn();

    if ($emp_id) {
        return (int) $emp_id;
    }

    $stmt = $db->prepare("SELECT id, name, email, phone, role, avatar_path FROM users WHERE id = ? AND company_id = ?");
    $stmt->execute([$user_id, $company_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        return null;
    }

    $stmt = $db->prepare("
        INSERT INTO employees (company_id, user_id, name, email, phone, role_title, avatar_path, status, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'active', NOW(), NOW())
    ");
    $stmt->execute([
        $company_id,
        $user_id,
        $user['name'],
        $user['email'],
        $user['phone'],
        $user['role'] ?? 'agent',
        $user['avatar_path']
    ]);

    return (int) $db->lastInsertId();
}
