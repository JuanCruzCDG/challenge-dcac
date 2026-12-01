<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\ApiException;
use App\Core\Request;
use App\Core\Response;
use App\Service\ProductService;

final class ProductController
{
    private ProductService $service;

    public function __construct(ProductService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request): void
    {
        $products = $this->service->listProducts();
        Response::json(['data' => $products], 200);
    }

    public function show(Request $request): void
    {
        $id = $this->parseId($request->param('id'));
        $product = $this->service->getProduct($id);
        Response::json(['data' => $product], 200);
    }

    public function store(Request $request): void
    {
        $product = $this->service->createProduct($request->body());
        Response::json(['data' => $product], 201);
    }

    public function update(Request $request): void
    {
        $id = $this->parseId($request->param('id'));
        $product = $this->service->updateProduct($id, $request->body());
        Response::json(['data' => $product], 200);
    }

    public function destroy(Request $request): void
    {
        $id = $this->parseId($request->param('id'));
        $this->service->deleteProduct($id);
        http_response_code(204);
    }

    private function parseId(?string $raw): int
    {
        if ($raw === null || !ctype_digit($raw) || (int) $raw <= 0) {
            throw new ApiException('Invalid product id', 400);
        }
        return (int) $raw;
    }
}
