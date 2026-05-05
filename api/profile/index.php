<?php
// ============================================================
//  GET/PUT /api/profile/index.php
//  FINDORA PROFILE API
// ============================================================

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/response.php';
require_once __DIR__ . '/../_core/tenant-middleware.php';

requireAuth();

$db = getDB();

// ============================================================
// GET PROFILE
// ============================================================

if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    // ── GET USER + COMPANY ───────────────────────────────
    $stmt = $db->prepare("
        SELECT
            u.id,
            u.name,
            u.email,
            u.phone,
            u.role,
            u.agent_type,
            u.avatar_path,
            u.company_id,
            u.created_at,

            c.name AS company_name,
            c.logo AS company_logo,
            c.plan,
            c.subscription_status

        FROM users u

        INNER JOIN companies c
            ON c.id = u.company_id

        WHERE u.id = ?
        AND u.company_id = ?

        LIMIT 1
    ");

    $stmt->execute([
        $currentUser['id'],
        $currentUser['company_id']
    ]);

    $user = $stmt->fetch();

    if (!$user) {
        fail('User not found.', 404);
    }

    // ── GET PROFILE ──────────────────────────────────────
    $profileStmt = $db->prepare("
        SELECT *
        FROM user_profiles
        WHERE user_id = ?
        AND company_id = ?
        LIMIT 1
    ");

    $profileStmt->execute([
        $currentUser['id'],
        $currentUser['company_id']
    ]);

    $profile = $profileStmt->fetch();

    // ── AUTO CREATE PROFILE ──────────────────────────────
    if (!$profile) {

        $db->prepare("
            INSERT INTO user_profiles (
                user_id,
                company_id,
                role,
                phone,
                agent_type,
                created_at
            )
            VALUES (?, ?, ?, ?, ?, NOW())
        ")->execute([
            $currentUser['id'],
            $currentUser['company_id'],
            $user['role'],
            $user['phone'],
            $user['agent_type']
        ]);

        $profileStmt->execute([
            $currentUser['id'],
            $currentUser['company_id']
        ]);

        $profile = $profileStmt->fetch();
    }

    ok([
        'user' => [
            'id'                  => (int)$user['id'],
            'name'                => htmlspecialchars($user['name'], ENT_QUOTES),
            'email'               => htmlspecialchars($user['email'], ENT_QUOTES),
            'phone'               => htmlspecialchars($user['phone'] ?? '', ENT_QUOTES),
            'role'                => $user['role'],
            'agent_type'          => $user['agent_type'],
            'avatar_path'         => $user['avatar_path'],

            // COMPANY
            'company_id'          => (int)$user['company_id'],
            'company_name'        => htmlspecialchars($user['company_name'], ENT_QUOTES),
            'company_logo'        => $user['company_logo'],
            'plan'                => $user['plan'],
            'subscription_status' => $user['subscription_status'],

            'created_at'          => $user['created_at'],
        ],

        'profile' => [
            'address'           => htmlspecialchars($profile['address'] ?? '', ENT_QUOTES),
            'city'              => htmlspecialchars($profile['city'] ?? '', ENT_QUOTES),
            'country'           => htmlspecialchars($profile['country'] ?? '', ENT_QUOTES),
            'bio'               => htmlspecialchars($profile['bio'] ?? '', ENT_QUOTES),
            'department'        => htmlspecialchars($profile['department'] ?? '', ENT_QUOTES),
            'emergency_contact' => htmlspecialchars($profile['emergency_contact'] ?? '', ENT_QUOTES),
            'emergency_phone'   => htmlspecialchars($profile['emergency_phone'] ?? '', ENT_QUOTES),
        ]

    ], 'Profile retrieved successfully.');

    exit;
}

// ============================================================
// UPDATE PROFILE
// ============================================================

if (
    $_SERVER['REQUEST_METHOD'] === 'PUT' ||
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {

    $body = json_decode(file_get_contents('php://input'), true);

    if (!is_array($body)) {
        $body = $_POST;
    }

    // ── USER FIELDS ──────────────────────────────────────
    $name  = trim($body['name'] ?? '');
    $phone = trim($body['phone'] ?? '');

    // ── PROFILE FIELDS ───────────────────────────────────
    $address           = trim($body['address'] ?? '');
    $city              = trim($body['city'] ?? '');
    $country           = trim($body['country'] ?? '');
    $bio               = trim($body['bio'] ?? '');
    $department        = trim($body['department'] ?? '');
    $emergency_contact = trim($body['emergency_contact'] ?? '');
    $emergency_phone   = trim($body['emergency_phone'] ?? '');

    // ── VALIDATION ───────────────────────────────────────
    $errors = [];

    if (
        $name !== '' &&
        (mb_strlen($name) < 2 || mb_strlen($name) > 100)
    ) {
        $errors['name'] = 'Name must be 2–100 characters.';
    }

    if (
        $phone !== '' &&
        !preg_match('/^[\d\s\+\-\(\)]{7,30}$/', $phone)
    ) {
        $errors['phone'] = 'Invalid phone number format.';
    }

    if (!empty($errors)) {
        fail('Validation failed.', 422, $errors);
    }

    try {

        $db->beginTransaction();

        // ── UPDATE USERS ────────────────────────────────
        $db->prepare("
            UPDATE users
            SET
                name = ?,
                phone = ?,
                updated_at = NOW()
            WHERE id = ?
            AND company_id = ?
        ")->execute([
            $name,
            $phone ?: null,
            $currentUser['id'],
            $currentUser['company_id']
        ]);

        // ── CHECK PROFILE EXISTS ───────────────────────
        $profileCheck = $db->prepare("
            SELECT id
            FROM user_profiles
            WHERE user_id = ?
            AND company_id = ?
            LIMIT 1
        ");

        $profileCheck->execute([
            $currentUser['id'],
            $currentUser['company_id']
        ]);

        $existingProfile = $profileCheck->fetch();

        if ($existingProfile) {

            // ── UPDATE PROFILE ─────────────────────────
            $db->prepare("
                UPDATE user_profiles
                SET
                    address = ?,
                    city = ?,
                    country = ?,
                    bio = ?,
                    department = ?,
                    emergency_contact = ?,
                    emergency_phone = ?,
                    updated_at = NOW()

                WHERE user_id = ?
                AND company_id = ?
            ")->execute([
                $address ?: null,
                $city ?: null,
                $country ?: null,
                $bio ?: null,
                $department ?: null,
                $emergency_contact ?: null,
                $emergency_phone ?: null,
                $currentUser['id'],
                $currentUser['company_id']
            ]);

        } else {

            // ── CREATE PROFILE ─────────────────────────
            $db->prepare("
                INSERT INTO user_profiles (
                    user_id,
                    company_id,
                    role,
                    phone,
                    address,
                    city,
                    country,
                    bio,
                    department,
                    emergency_contact,
                    emergency_phone,
                    created_at
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ")->execute([
                $currentUser['id'],
                $currentUser['company_id'],
                $currentUser['role'],
                $phone ?: null,
                $address ?: null,
                $city ?: null,
                $country ?: null,
                $bio ?: null,
                $department ?: null,
                $emergency_contact ?: null,
                $emergency_phone ?: null
            ]);
        }

        $db->commit();

        ok([], 'Profile updated successfully.');

    } catch (Exception $e) {

        $db->rollBack();

        error_log(
            'Profile update error: ' . $e->getMessage()
        );

        fail('Failed to update profile.', 500);
    }

    exit;
}

// ============================================================
// INVALID METHOD
// ============================================================

fail('Method not allowed.', 405);