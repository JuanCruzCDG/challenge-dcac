<?php

declare(strict_types=1);

$rootPath = dirname(__DIR__);

require_once $rootPath . '/src/Core/Autoloader.php';

App\Core\Autoloader::register($rootPath . '/src');

$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$requestUri = is_string($requestUri) ? rtrim($requestUri, '/') : '/';
if ($requestUri === '') {
    $requestUri = '/';
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($requestUri === '/' || $requestUri === '/index.html')) {
    $appFile = __DIR__ . '/app.html';
    if (!is_file($appFile)) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Frontend file not found.';
        exit;
    }
    header('Content-Type: text/html; charset=utf-8');
    readfile($appFile);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

set_exception_handler(static function (Throwable $e): void {
    if ($e instanceof App\Core\ApiException) {
        App\Core\Response::json(['error' => $e->getMessage(), 'details' => $e->getDetails()], $e->getStatusCode());
        return;
    }

    $isDebug = filter_var(App\Config\Env::get('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN);
    App\Core\Response::json([
        'error' => 'Internal server error',
        'details' => $isDebug ? $e->getMessage() : null,
    ], 500);
});

try {
    App\Config\Env::load($rootPath . '/.env');
    App\Config\Database::getInstance();

    $router = new App\Core\Router();
    require $rootPath . '/src/Routes/api.php';

    $request = new App\Core\Request();
    $router->dispatch($request);
} catch (Throwable $e) {
    if ($e instanceof App\Core\ApiException) {
        App\Core\Response::json(['error' => $e->getMessage(), 'details' => $e->getDetails()], $e->getStatusCode());
    } else {
        $isDebug = filter_var(App\Config\Env::get('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN);
        App\Core\Response::json([
            'error' => 'Internal server error',
            'details' => $isDebug ? $e->getMessage() : null,
        ], 500);
    }
}
