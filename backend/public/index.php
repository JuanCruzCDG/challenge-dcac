<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Core/Autoloader.php';

use App\Core\Autoloader;
use App\Core\Router;
use App\Core\Request;
use App\Core\Response;
use App\Core\ApiException;
use App\Config\Database;
use App\Config\Env;

Autoloader::register(__DIR__ . '/../src');

$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$requestUri = rtrim($requestUri ?: '/', '/');
if ($requestUri === '') {
    $requestUri = '/';
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($requestUri === '/' || $requestUri === '/index.html')) {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/app.html');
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

set_exception_handler(function (Throwable $e): void {
    if ($e instanceof ApiException) {
        Response::json(['error' => $e->getMessage(), 'details' => $e->getDetails()], $e->getStatusCode());
        return;
    }

    $isDebug = filter_var(Env::get('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN);
    Response::json([
        'error' => 'Internal server error',
        'details' => $isDebug ? $e->getMessage() : null,
    ], 500);
});

try {
    Env::load(__DIR__ . '/../.env');
    Database::getInstance();

    $router = new Router();
    require __DIR__ . '/../src/Routes/api.php';

    $request = new Request();
    $router->dispatch($request);
} catch (Throwable $e) {
    if ($e instanceof ApiException) {
        Response::json(['error' => $e->getMessage(), 'details' => $e->getDetails()], $e->getStatusCode());
    } else {
        $isDebug = filter_var(Env::get('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN);
        Response::json([
            'error' => 'Internal server error',
            'details' => $isDebug ? $e->getMessage() : null,
        ], 500);
    }
}
