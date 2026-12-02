<?php

declare(strict_types=1);

use App\Core\Router;
use App\Config\Database;
use App\Service\ProductService;
use App\Controller\ProductController;
use App\Repository\ProductRepository;

$connection = Database::getInstance()->connection();
$repository = new ProductRepository($connection);
$service    = new ProductService($repository);
$controller = new ProductController($service);

$router->get(   '/productos',      [$controller, 'index']);
$router->get(   '/productos/{id}', [$controller, 'show']);
$router->post(  '/productos',      [$controller, 'store']);
$router->put(   '/productos/{id}', [$controller, 'update']);
$router->delete('/productos/{id}', [$controller, 'destroy']);
