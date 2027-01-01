<?php
// Load environment variables
function loadEnv($path) {
    if (!file_exists($path)) {
        throw new Exception('.env file not found');
    }
    
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0 || strpos($line, '=') === false) continue;
        
        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        
        if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
            putenv(sprintf('%s=%s', $name, $value));
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
}

// Load environment
loadEnv(__DIR__ . '/.env');

// Security constants
// Folder the app is served from, e.g. "/ecommerce-app/". Used by <base href> and redirects.
$rel = substr(str_replace('\\', '/', (string) realpath($_SERVER['SCRIPT_FILENAME'] ?? '')), strlen(str_replace('\\', '/', __DIR__)));
$script = $_SERVER['SCRIPT_NAME'] ?? '';
define('BASE_URL', rtrim(substr($script, 0, strlen($script) - strlen($rel)), '/') . '/');

define('APP_URL', $_ENV['APP_URL'] ?? 'http://localhost/ecommerce-app');
define('APP_ENV', $_ENV['APP_ENV'] ?? 'production');
define('APP_DEBUG', filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN));

// Session configuration only if session hasn't started
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', APP_ENV === 'production' ? 1 : 0);
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.gc_maxlifetime', $_ENV['SESSION_LIFETIME'] ?? 7200);
    session_start();
}

// Error reporting
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}
// Block cross-site form/AJAX posts (CSRF)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $site = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';
    $origin = parse_url($_SERVER['HTTP_ORIGIN'] ?? '', PHP_URL_HOST);
    $host = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
    if ($site === 'cross-site' || ($origin && $origin !== $host)) {
        http_response_code(403);
        exit('Cross-site request blocked');
    }
}
