<?php
ob_start();
// ============================================================
// Findoraa CRM — Central Configuration
// ============================================================

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!defined('DB_HOST')) define('DB_HOST',    'localhost');
if (!defined('DB_NAME')) define('DB_NAME',    'findoraa_crm');
if (!defined('DB_USER')) define('DB_USER',    'root');
if (!defined('DB_PASS')) define('DB_PASS',    '');
if (!defined('DB_CHARSET')) define('DB_CHARSET', 'utf8mb4');

if (!defined('APP_URL')) define('APP_URL',     'http://localhost/findoraa-crm');
if (!defined('UPLOADS_DIR')) define('UPLOADS_DIR', __DIR__ . '/uploads');
if (!defined('UPLOADS_URL')) define('UPLOADS_URL', APP_URL . '/uploads');

if (!defined('SESSION_LIFETIME')) define('SESSION_LIFETIME',      3600 * 8);
if (!defined('REMEMBER_ME_DAYS')) define('REMEMBER_ME_DAYS',      30);
if (!defined('MAX_LOGIN_ATTEMPTS')) define('MAX_LOGIN_ATTEMPTS',    5);
if (!defined('LOGIN_LOCKOUT_MINUTES')) define('LOGIN_LOCKOUT_MINUTES', 15);
if (!defined('ALLOWED_ORIGIN')) define('ALLOWED_ORIGIN',        'http://localhost');

// ============================================================
// Composer + dotenv (Optional for Exam/Local)
// ============================================================

$autoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoload)) {
    require_once $autoload;
    if (!isset($GLOBALS['DOTENV_LOADED'])) {
        $dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
        $dotenv->safeLoad();
        $GLOBALS['DOTENV_LOADED'] = true;
    }
}