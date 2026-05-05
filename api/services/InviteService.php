<?php

require_once __DIR__ . '/../_core/db.php';
require_once __DIR__ . '/../_core/mailer.php';

class InviteService
{
    private PDO $db;
    private array $currentUser;

    public function __construct(PDO $db, array $currentUser)
    {
        $this->db = $db;
        $this->currentUser = $currentUser;
    }

    // ─────────────────────────────────────────────
    // CREATE INVITE
    // ─────────────────────────────────────────────
    public function createInvite($name, $email, $role): array
    {
        $this->ensureUniqueEmail($email);

        $this->db->beginTransaction();

        try {

            // 1. create inactive user
            $this->db->prepare("
                INSERT INTO users (name, email, role, company_id, is_active, created_at)
                VALUES (?, ?, ?, ?, 0, NOW())
            ")->execute([
                $name,
                $email,
                $role,
                $this->currentUser['company_id']
            ]);

            $userId = $this->db->lastInsertId();

            // 2. generate invite
            $token = bin2hex(random_bytes(32));
            $hash  = hash('sha256', $token);

            $this->db->prepare("
                INSERT INTO user_invites 
                (user_id, token, status, expires_at, created_at, company_id)
                VALUES (?, ?, 'pending', DATE_ADD(NOW(), INTERVAL 1 DAY), NOW(), ?)
            ")->execute([
                $userId,
                $hash,
                $this->currentUser['company_id']
            ]);

            $this->db->commit();

            $this->sendInviteEmail($email, $name, $token);

            return [
                'user_id' => $userId,
                'invite_link' => $this->generateLink($token)
            ];

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // ─────────────────────────────────────────────
    // RESEND INVITE
    // ─────────────────────────────────────────────
    public function resendInvite($inviteId): array
    {
        $invite = $this->getInvite($inviteId);

        if ($invite['used_at']) {
            throw new Exception("Invite already accepted");
        }

        if ($invite['revoked_at']) {
            throw new Exception("Invite revoked");
        }

        $token = bin2hex(random_bytes(32));
        $hash  = hash('sha256', $token);

        $this->db->prepare("
            UPDATE user_invites 
            SET token = ?,
                resend_count = resend_count + 1,
                sent_at = NOW(),
                status = 'pending'
            WHERE id = ?
        ")->execute([$hash, $inviteId]);

        return [
            'invite_link' => $this->generateLink($token)
        ];
    }

    // ─────────────────────────────────────────────
    // REVOKE INVITE
    // ─────────────────────────────────────────────
    public function revokeInvite($inviteId): bool
    {
        $invite = $this->getInvite($inviteId);

        if ($invite['used_at']) {
            throw new Exception("Already accepted");
        }

        return $this->db->prepare("
            UPDATE user_invites
            SET status = 'revoked',
                revoked_at = NOW()
            WHERE id = ?
        ")->execute([$inviteId]);
    }

    // ─────────────────────────────────────────────
    // ACCEPT INVITE
    // ─────────────────────────────────────────────
    public function acceptInvite($token, $password): array
    {
        $hash = hash('sha256', $token);

        $stmt = $this->db->prepare("
            SELECT i.*, u.email, u.name, u.company_id
            FROM user_invites i
            JOIN users u ON u.id = i.user_id
            WHERE i.token = ?
            LIMIT 1
        ");

        $stmt->execute([$hash]);
        $invite = $stmt->fetch();

        if (!$invite) {
            throw new Exception("Invalid invite");
        }

        if ($invite['used_at']) {
            throw new Exception("Already used");
        }

        if ($invite['revoked_at']) {
            throw new Exception("Revoked invite");
        }

        if (strtotime($invite['expires_at']) < time()) {
            throw new Exception("Expired invite");
        }

        $this->db->beginTransaction();

        try {

            $this->db->prepare("
                UPDATE users
                SET password_hash = ?, is_active = 1
                WHERE id = ?
            ")->execute([
                password_hash($password, PASSWORD_BCRYPT),
                $invite['user_id']
            ]);

            $this->db->prepare("
                UPDATE user_invites
                SET used_at = NOW(), status = 'accepted'
                WHERE id = ?
            ")->execute([$invite['id']]);

            $this->db->commit();

            return [
                'user_id' => $invite['user_id'],
                'email' => $invite['email'],
                'name' => $invite['name']
            ];

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // ─────────────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────────────

    private function getInvite($id)
    {
        $stmt = $this->db->prepare("
            SELECT * FROM user_invites
            WHERE id = ? AND company_id = ?
        ");

        $stmt->execute([$id, $this->currentUser['company_id']]);

        $invite = $stmt->fetch();

        if (!$invite) {
            throw new Exception("Invite not found");
        }

        return $invite;
    }

    private function ensureUniqueEmail($email)
    {
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            throw new Exception("Email already exists");
        }
    }

    private function generateLink($token): string
    {
        return ($_ENV['APP_URL'] ?? 'http://localhost')
            . "/set-password.html?token=" . $token;
    }

    private function sendInviteEmail($email, $name, $token)
    {
        $mail = getMailer();

        if (!$mail) return;

        $link = $this->generateLink($token);

        $mail->addAddress($email, $name);
        $mail->isHTML(true);
        $mail->Subject = "You're invited";

        $mail->Body = "
            <h2>Welcome $name</h2>
            <p>Click to join:</p>
            <a href='$link'>Set Password</a>
        ";

        $mail->send();
    }
}