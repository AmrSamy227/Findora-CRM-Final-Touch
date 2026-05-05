<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

/**
 * Create configured mailer instance
 */
function getMailer() {

    $mail = new PHPMailer(true);

    try {

        // =========================
        // DEBUG MODE (0 = production, 2 = dev)
        // =========================
        $mail->SMTPDebug = 0;
        $mail->Debugoutput = 'error_log';

        // =========================
        // SMTP CONFIG
        // =========================
        $mail->isSMTP();

        $host = $_ENV['MAILER_HOST'] ?? 'smtp.gmail.com';
        $port = $_ENV['MAILER_PORT'] ?? 587;

        $mail->Host = $host;
        $mail->SMTPAuth = true;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $port;

        // =========================
        // ENV CREDENTIALS
        // =========================
        $username = $_ENV['MAILER_USERNAME'] ?? null;
        $password = $_ENV['MAILER_PASSWORD'] ?? null;

        if (!$username || !$password) {
            error_log("❌ MAILER ERROR: Missing MAILER_USERNAME or MAILER_PASSWORD in .env");
            return null;
        }

        $mail->Username = $username;
        $mail->Password = $password;

        // =========================
        // CHARSET
        // =========================
        $mail->CharSet = 'UTF-8';

        // =========================
        // SENDER INFO
        // =========================
        $mail->setFrom($username, 'FINDORAA CRM');

        return $mail;

    } catch (Exception $e) {
        error_log("❌ MAILER INIT ERROR: " . $e->getMessage());
        return null;
    }
}