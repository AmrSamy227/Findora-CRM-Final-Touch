<?php
require_once __DIR__ . '/api/_core/db.php';

header('Content-Type: text/plain');

echo "--- Findora CRM Deployment Test ---\n";
echo "Testing Database Connection...\n";

try {
    $db = getDB();
    echo "SUCCESS: Connected to database successfully.\n";
    
    $stmt = $db->query("SELECT VERSION() as version");
    $row = $stmt->fetch();
    echo "MySQL Version: " . $row['version'] . "\n";
    
} catch (Exception $e) {
    echo "FAILURE: Could not connect to database.\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "\nCheck your .env file credentials and ensure the hostname is correct for InfinityFree.\n";
}

echo "\nTesting Mailer Configuration...\n";
require_once __DIR__ . '/api/_core/mailer.php';
try {
    $mail = getMailer();
    if ($mail) {
        echo "SUCCESS: Mailer initialized correctly.\n";
        echo "SMTP Host: " . $mail->Host . "\n";
    } else {
        echo "FAILURE: getMailer() returned null. Check .env variables.\n";
    }
} catch (Exception $e) {
    echo "EXCEPTION: " . $e->getMessage() . "\n";
}
