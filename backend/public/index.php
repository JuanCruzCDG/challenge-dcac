<?php

declare(strict_types=1);

use App\Config\Database;
use App\Config\Env;
use App\Core\ApiException;
use App\Core\Autoloader;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;

$rootPath = dirname(__DIR__);

require_once $rootPath . '/src/Core/Autoloader.php';

Autoloader::register($rootPath . '/src');

$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$requestUri = is_string($requestUri) ? rtrim($requestUri, '/') : '/';

if ($requestUri === '') $requestUri = '/';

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

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

set_exception_handler(static function (Throwable $exception): void {
    if ($exception instanceof ApiException) {
        Response::json([
                'error'   => $exception->getMessage(),
                'details' => $exception->getDetails()
            ], $exception->getStatusCode()
        );

        return;
    }

    $isDebug = filter_var(Env::get('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN);

    Response::json([
        'error'   => 'Internal server error',
        'details' => $isDebug ? $exception->getMessage() : null,
    ], 500);
});

try {
    Env::load($rootPath . '/.env');
    Database::getInstance();

    $router = new Router();
    require $rootPath . '/src/Routes/api.php';

    $request = new Request();
    $router->dispatch($request);
} catch (Throwable $exception) {
    if ($exception instanceof ApiException) {
       Response::json([
                'error'   => $exception->getMessage(), 
                'details' => $exception->getDetails()
            ], $exception->getStatusCode()
        );
    } else {
        $isDebug = filter_var(Env::get('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN);
        Response::json([
            'error'   => 'Internal server error',
            'details' => $isDebug ? $exception->getMessage() : null,
        ], 500);
    }
}
