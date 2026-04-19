<?php
// ============================================================
// Stockora POS Pro - Database Configuration
// ============================================================
if (!defined('DB_PATH')) define('DB_PATH', __DIR__ . '/../database/stockora.db');
if (!defined('APP_NAME')) define('APP_NAME', 'Stockora POS Pro');
if (!defined('APP_VERSION')) define('APP_VERSION', '1.0.0');
if (!defined('CURRENCY')) define('CURRENCY', 'PKR');
if (!defined('CURRENCY_SYMBOL')) define('CURRENCY_SYMBOL', 'Rs.');
if (!defined('SUBSCRIPTION_PRICE')) define('SUBSCRIPTION_PRICE', 10000);
if (!defined('BASE_URL')) define('BASE_URL', 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost:3000'));
if (!defined('UPLOAD_PATH')) define('UPLOAD_PATH', __DIR__ . '/../assets/uploads/');
if (!defined('UPLOAD_URL')) define('UPLOAD_URL', BASE_URL . '/assets/uploads/');
if (!defined('SESSION_TIMEOUT')) define('SESSION_TIMEOUT', 3600);

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Timezone
date_default_timezone_set('Asia/Karachi');

// ============================================================
// Database Connection
// ============================================================
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dbDir = dirname(DB_PATH);
        if (!is_dir($dbDir)) {
            mkdir($dbDir, 0755, true);
        }
        try {
            $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $pdo->exec("PRAGMA foreign_keys = ON");
            $pdo->exec("PRAGMA journal_mode = WAL");
            $pdo->exec("PRAGMA synchronous = NORMAL");
            $pdo->exec("PRAGMA cache_size = 10000");
        } catch (PDOException $e) {
            die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

// ============================================================
// Initialize Database
// ============================================================
function initDatabase(): void {
    $schemaFile = __DIR__ . '/../migrations/schema.sql';
    if (!file_exists($schemaFile)) return;
    
    $dbDir = dirname(DB_PATH);
    if (!is_dir($dbDir)) mkdir($dbDir, 0755, true);
    
    // Use sqlite3 CLI for reliable multi-statement execution
    $dbPath = escapeshellarg(DB_PATH);
    $schemaPath = escapeshellarg($schemaFile);
    exec("sqlite3 {$dbPath} < {$schemaPath} 2>/dev/null");
}

// Initialize on first load
if (!file_exists(DB_PATH)) {
    initDatabase();
}
