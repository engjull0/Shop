<?php
declare(strict_types=1);

set_exception_handler(static function (Throwable $exception): void {
    error_log('Unhandled application exception: ' . $exception);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
    }
    exit('An unexpected error occurred. Check the application logs.');
});

$localConfig = [];
$localConfigPath = __DIR__ . '/.env';
if (is_file($localConfigPath)) {
    $parsedConfig = parse_ini_file($localConfigPath, false, INI_SCANNER_RAW);
    if ($parsedConfig === false) {
        throw new RuntimeException('Unable to parse the local environment file.');
    }
    $localConfig = $parsedConfig;
}

$env = static function (string $key, string $default = '') use ($localConfig): string {
    $value = getenv($key);

    return $value === false ? (string) ($localConfig[$key] ?? $default) : $value;
};

$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params([
    'httponly' => true,
    'secure' => $isHttps,
    'samesite' => 'Lax',
]);
ini_set('session.use_strict_mode', '1');
session_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');

require_once __DIR__ . '/includes/functions.php';

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

function isAdmin(): bool
{
    if (!isLoggedIn()) {
        return false;
    }

    static $role = null;
    if ($role === null) {
        try {
            global $pdo;
            $statement = $pdo->prepare('SELECT role FROM users WHERE id = ?');
            $statement->execute([$_SESSION['user_id']]);
            $role = $statement->fetchColumn();
            if (is_string($role)) {
                $_SESSION['role'] = $role;
            }
        } catch (PDOException) {
            $role = false;
        }
    }

    return $role === 'admin';
}

$host = $env('DB_HOST', '127.0.0.1');
$database = $env('DB_NAME', 'neon_market');
$username = $env('DB_USER', 'shop_app');
$password = $env('DB_PASSWORD');
$charset = 'utf8mb4';

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$database};charset={$charset}",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    error_log('Database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Database connection failed. Check the setup instructions and try again.');
}
