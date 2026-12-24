<?php
/**
 * PELITA - Application Configuration
 * @version 2.1.0
 */

require_once __DIR__ . '/../classes/EnvLoader.php';

$envFile = dirname(__DIR__) . '/.env';
if (file_exists($envFile)) {
    EnvLoader::load($envFile);
}

// Detect Environment (support host header with port, e.g. 127.0.0.1:8091)
$httpHost = $_SERVER['HTTP_HOST'] ?? '';
$hostOnly = explode(':', $httpHost)[0];
$is_localhost = PHP_SAPI === 'cli'
    ? (getenv('APP_ENV') ?: 'local') === 'local'
    : in_array($hostOnly, ['localhost', '127.0.0.1', '::1'], true);

// Error Reporting (ikuti APP_DEBUG di .env; nonaktif di produksi)
$envDebug = getenv('APP_DEBUG');
$isDebug = $envDebug !== false
    ? filter_var($envDebug, FILTER_VALIDATE_BOOLEAN)
    : $is_localhost;

if ($isDebug) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Session Configuration
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
ini_set('session.cookie_httponly', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_secure', $isHttps ? '1' : '0');

// Base URL (prioritas .env, fallback sesuai environment)
$envBaseUrl = trim((string) (getenv('BASE_URL') ?: ''));
define('BASE_URL', $envBaseUrl !== ''
    ? rtrim($envBaseUrl, '/')
    : ($is_localhost ? 'http://localhost/pelita' : 'https://pelita.bpsjember.my.id')
);

// Application Info
define('APP_NAME', 'PELITA');
define('APP_FULL_NAME', 'Pelayanan & Lihat Tamu');
define('APP_VERSION', '2.1.0');
define('APP_TAGLINE', 'Menerangi Pelayanan, Memandu Pembangunan');
define('APP_YEAR', date('Y'));

// Institution Info
define('INSTITUTION_NAME', 'BPS Kabupaten Jember');
define('INSTITUTION_ADDRESS', 'Jl. Cendrawasih No. 20, Jember 68121, East Java, Indonesia');
define('INSTITUTION_PHONE', '(0331) 487642');
define('INSTITUTION_FAX', '(0331) 427533');
define('INSTITUTION_EMAIL', 'bps3509@bps.go.id');
define('INSTITUTION_WEBSITE', 'https://jemberkab.bps.go.id');

// Paths
define('ROOT_PATH', dirname(__DIR__));
define('CONFIG_PATH', ROOT_PATH . '/config');
define('CLASSES_PATH', ROOT_PATH . '/classes');
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('ASSETS_PATH', PUBLIC_PATH . '/assets');

// Pagination
define('ITEMS_PER_PAGE', 20);

// Upload Settings
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'pdf']);
