#!/usr/bin/env php
<?php
// ============================================================
//  generate-hashes.php
//  Run once: php generate-hashes.php
//  Copy the output hashes into db/seed.sql
// ============================================================

$password = 'Password123';
$hash     = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

echo "Password: {$password}\n";
echo "Hash:     {$hash}\n\n";
echo "Verification: " . (password_verify($password, $hash) ? "✓ PASS" : "✗ FAIL") . "\n\n";

echo "--- UPDATE seed.sql with this hash for all 3 users ---\n";
echo "Replace the placeholder hash in INSERT INTO \`users\` with:\n";
echo "{$hash}\n";
