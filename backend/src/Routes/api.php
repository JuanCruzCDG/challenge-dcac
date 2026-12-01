<?php

declare(strict_types=1);

use App\Config\Database;
use App\Controller\ProductController;
use App\Repository\ProductRepository;
use App\Service\ProductService;
use App\Core\Router;

$connection = Database::getInstance()->connection();
$repository = new ProductRepository($connection);
$service = new ProductService($repository);
$controller = new ProductController($service);

$router->get('/productos', [$controller, 'index']);
$router->get('/productos/{id}', [$controller, 'show']);
$router->post('/productos', [$controller, 'store']);
$router->put('/productos/{id}', [$controller, 'update']);
$router->delete('/productos/{id}', [$controller, 'destroy']);
