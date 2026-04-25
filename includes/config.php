<?php
// ============================================================
// Stockora POS Pro - Database Configuration (MySQL)
// ============================================================
if (!defined('DB_HOST'))     define('DB_HOST',     'localhost');
if (!defined('DB_PORT'))     define('DB_PORT',     '3306');
if (!defined('DB_NAME'))     define('DB_NAME',     'stockora');
if (!defined('DB_USER'))     define('DB_USER',     'root');
if (!defined('DB_PASS'))     define('DB_PASS',     'stockora2024');
if (!defined('DB_CHARSET'))  define('DB_CHARSET',  'utf8mb4');

if (!defined('APP_NAME'))         define('APP_NAME',         'Stockora POS Pro');
if (!defined('APP_VERSION'))      define('APP_VERSION',      '1.0.0');
if (!defined('CURRENCY'))         define('CURRENCY',         'PKR');
if (!defined('PKR_SYMBOL'))       define('PKR_SYMBOL',       'Rs.');
if (!defined('SUBSCRIPTION_PRICE')) define('SUBSCRIPTION_PRICE', 10000);
if (!defined('BASE_URL'))         define('BASE_URL',         'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost:3000'));
if (!defined('UPLOAD_PATH'))      define('UPLOAD_PATH',      __DIR__ . '/../assets/uploads/');
if (!defined('UPLOAD_URL'))       define('UPLOAD_URL',       BASE_URL . '/assets/uploads/');
if (!defined('SESSION_TIMEOUT'))  define('SESSION_TIMEOUT',  3600);

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Timezone
date_default_timezone_set('Asia/Karachi');

// ============================================================
// MySQL Database Connection
// ============================================================
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
        );
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
            ]);
        } catch (PDOException $e) {
            die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

// ============================================================
// Initialize Database (MySQL)
// ============================================================
function initDatabase(): void {
    $schemaFile = __DIR__ . '/../migrations/mysql_schema.sql';
    if (!file_exists($schemaFile)) return;

    try {
        $dsn = sprintf('mysql:host=%s;port=%s;charset=%s', DB_HOST, DB_PORT, DB_CHARSET);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `" . DB_NAME . "`");
        $sql = file_get_contents($schemaFile);
        $pdo->exec($sql);
    } catch (PDOException $e) {
        error_log('Database init failed: ' . $e->getMessage());
    }
}
