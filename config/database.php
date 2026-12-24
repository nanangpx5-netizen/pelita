<?php
/**
 * PELITA - Database Configuration
 * Dual Environment: Localhost & Online Hosting (Web & CLI)
 */

require_once __DIR__ . '/../classes/EnvLoader.php';

$envPath = __DIR__ . '/../.env';

// 1. Load file .env jika filenya ada (lokal maupun hosting)
if (file_exists($envPath)) {
    EnvLoader::load($envPath);
}

// 2. Deteksi apakah berjalan di localhost web (CLI tidak dianggap localhost jika .env tersedia)
$httpHost = $_SERVER['HTTP_HOST'] ?? '';
$hostOnly = explode(':', $httpHost)[0];
$is_localhost_web = PHP_SAPI !== 'cli' && in_array($hostOnly, ['localhost', '127.0.0.1', '::1'], true);
$hasEnvDb = getenv('DB_NAME') !== false && getenv('DB_NAME') !== '';

if ($hasEnvDb || !$is_localhost_web) {
    // ===================================================
    // OPSI A: KONFIGURASI DARI .ENV / HOSTING PRODUKSI
    // ===================================================
    define('DB_TYPE', getenv('DB_TYPE') ?: 'mysql');
    define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
    define('DB_PORT', getenv('DB_PORT') ?: '3306');
    define('DB_NAME', getenv('DB_NAME') ?: '');
    define('DB_USER', getenv('DB_USER') ?: '');
    define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
} else {
    // ===================================================
    // OPSI B: FALLBACK OTOMATIS LOCALHOST (XAMPP/Laragon)
    // ===================================================
    define('DB_TYPE', 'mysql');
    define('DB_HOST', 'localhost');
    define('DB_PORT', '3306');
    define('DB_NAME', 'pelita');
    define('DB_USER', 'root');
    define('DB_PASS', '');
}

// Setingan Tambahan
define('DB_SQLITE_PATH', getenv('DB_SQLITE_PATH') ?: 'database/pelita.sqlite');
define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');
define('DB_COLLATION', 'utf8mb4_unicode_ci');