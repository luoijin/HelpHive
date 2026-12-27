<?php
declare(strict_types=1);

// The PHP development router must let the built-in server deliver public assets.
if (PHP_SAPI === 'cli-server') {
    $assetPath = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    if ((str_starts_with($assetPath, '/assets/') || str_starts_with($assetPath, '/uploads/organizations/') || str_starts_with($assetPath, '/uploads/opportunities/')) && !str_contains($assetPath, "\0")) {
        $file = realpath(__DIR__ . $assetPath);
        if ($file && (str_starts_with($file, __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR)
            || str_starts_with($file, __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'organizations' . DIRECTORY_SEPARATOR)
            || str_starts_with($file, __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'opportunities' . DIRECTORY_SEPARATOR))
            && is_file($file) && in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)),
                ['css', 'js', 'png', 'jpg', 'jpeg', 'webp', 'svg', 'woff', 'woff2', 'ico'], true)) {
            return false;
        }
    }
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/config/env.php';
loadEnv(BASE_PATH . '/.env');
ini_set('display_errors', strtolower((string) env('APP_ENV', 'local')) === 'local' ? '1' : '0');

foreach (['utils/Database', 'utils/Auth', 'utils/Csrf', 'utils/helpers'] as $f) {
    require BASE_PATH . "/app/$f.php";
}
spl_autoload_register(function (string $class): void {
    foreach (['controllers', 'models', 'utils', 'utils/exporters'] as $dir) {
        $file = BASE_PATH . "/app/$dir/$class.php";
        if (is_file($file)) { require $file; return; }
    }
});
if (is_file(BASE_PATH . '/vendor/autoload.php')) { require BASE_PATH . '/vendor/autoload.php'; }

// Global Exception Handler (G-26)
set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    http_response_code(500);
    $isLocal = strtolower((string) env('APP_ENV', 'local')) === 'local';
    $viewPath = BASE_PATH . '/app/views/errors/500.php';
    if (file_exists($viewPath)) {
        require $viewPath;
    } else {
        echo '<h1>500 Internal Server Error</h1>';
        if ($isLocal) {
            echo '<pre>' . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>';
        } else {
            echo '<p>An unexpected error occurred. Please try again later.</p>';
        }
    }
    exit;
});
set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
    error_log("PHP error {$severity}: {$message} in {$file}:{$line}");
    return false;
});

Auth::boot();
$routes = require BASE_PATH . '/config/routes.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');

if ($method === 'POST') { Csrf::verify(); }

foreach ($routes as [$m, $pattern, $handler]) {
    $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>\d+)', $pattern) . '$#';
    if ($m === $method && preg_match($regex, $path, $matches)) {
        [$class, $action] = explode('@', $handler);
        $args = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
        (new $class())->$action(...array_map('intval', $args));
        exit;
    }
}
http_response_code(404);
echo 'Not found';
