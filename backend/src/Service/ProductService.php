<?php

declare(strict_types=1);

namespace App\Service;

use App\Config\Env;
use App\Core\ApiException;
use App\Entity\Product;
use App\Repository\ProductRepository;

final class ProductService
{
    private ProductRepository $repository;

    public function __construct(ProductRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listProducts(): array
    {
        $products = $this->repository->findAll();
        return array_map(fn(Product $p) => $this->toResponse($p), $products);
    }

    /**
     * @return array<string, mixed>
     */
    public function getProduct(int $id): array
    {
        $product = $this->repository->findById($id);
        if ($product === null) {
            throw new ApiException('Product not found', 404);
        }
        return $this->toResponse($product);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function createProduct(array $input): array
    {
        $data = $this->validate($input);
        $product = $this->repository->create($data);
        return $this->toResponse($product);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function updateProduct(int $id, array $input): array
    {
        $data = $this->validate($input);
        $product = $this->repository->update($id, $data);
        if ($product === null) {
            throw new ApiException('Product not found', 404);
        }
        return $this->toResponse($product);
    }

    public function deleteProduct(int $id): void
    {
        $deleted = $this->repository->delete($id);
        if (!$deleted) {
            throw new ApiException('Product not found', 404);
        }
    }

    /**
     * @param array<string, mixed> $input
     * @return array{nombre:string,descripcion:string,precio:float}
     */
    private function validate(array $input): array
    {
        $errors = [];

        $nombre = isset($input['nombre']) ? trim((string) $input['nombre']) : '';
        $descripcion = isset($input['descripcion']) ? trim((string) $input['descripcion']) : '';
        $precioRaw = $input['precio'] ?? null;

        if ($nombre === '') {
            $errors['nombre'] = 'nombre is required';
        } elseif (mb_strlen($nombre) > 255) {
            $errors['nombre'] = 'nombre must be 255 characters or less';
        }

        if ($descripcion === '') {
            $errors['descripcion'] = 'descripcion is required';
        }

        if ($precioRaw === null || $precioRaw === '') {
            $errors['precio'] = 'precio is required';
        } elseif (!is_numeric($precioRaw)) {
            $errors['precio'] = 'precio must be numeric';
        } else {
            $precio = (float) $precioRaw;
            if ($precio <= 0) {
                $errors['precio'] = 'precio must be greater than 0';
            }
        }

        if (!empty($errors)) {
            throw new ApiException('Validation failed', 422, $errors);
        }

        return [
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'precio' => round((float) $precioRaw, 2),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function toResponse(Product $product): array
    {
        $rate = Env::usdRate();
        $precioArs = $product->precio();
        $precioUsd = $rate > 0 ? round($precioArs / $rate, 2) : 0.0;

        $data = $product->toArray();
        $data['precio'] = round($precioArs, 2);
        $data['precio_usd'] = $precioUsd;
        return $data;
    }
}
