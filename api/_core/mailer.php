<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

function getMailer() {

    $mail = new PHPMailer(true);

    try {

        $mail->SMTPDebug = ($_ENV['MAILER_DEBUG'] ?? 0);
        $mail->Debugoutput = 'error_log';

        $mail->isSMTP();

        $host = $_ENV['MAILER_HOST'] ?? 'smtp.gmail.com';
        $port = $_ENV['MAILER_PORT'] ?? 587;
        $secure = $_ENV['MAILER_SECURE'] ?? 'tls'; // 'tls' or 'ssl'

        $mail->Host = $host;
        $mail->SMTPAuth = true;
        
        if ($secure === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        }
        
        $mail->Port = $port;

        $username = $_ENV['MAILER_USERNAME'] ?? null;
        $password = $_ENV['MAILER_PASSWORD'] ?? null;

        if (!$username || !$password) {
            error_log("❌ MAILER ERROR: Missing MAILER_USERNAME or MAILER_PASSWORD in .env");
            return null;
        }

        $mail->Username = $username;
        $mail->Password = $password;

        $mail->CharSet = 'UTF-8';

        $fromEmail = $_ENV['MAILER_FROM_EMAIL'] ?? $username;
        $fromName  = $_ENV['MAILER_FROM_NAME'] ?? 'FINDORAA CRM';

        $mail->setFrom($fromEmail, $fromName);

        return $mail;

    } catch (Exception $e) {
        error_log("❌ MAILER INIT ERROR: " . $e->getMessage());
        return null;
    }
}