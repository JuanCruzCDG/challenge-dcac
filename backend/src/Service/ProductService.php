<?php

declare(strict_types=1);

namespace App\Service;

use App\Config\Env;
use App\Entity\Product;
use App\Core\ApiException;
use App\Repository\ProductRepository;

final class ProductService
{
    private ProductRepository $repository;

    /**
     * @param ProductRepository $repository
     */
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
     * @param int $id
     * @return array<string, mixed>
     * @throws ApiException cuando el producto no se encuentra.
     */
    public function getProduct(int $id): array
    {
        $product = $this->repository->findById($id);

        if ($product === null) throw new ApiException('Producto no encontrado', 404);

        return $this->toResponse($product);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     * @throws ApiException cuando falla la validación.
     */
    public function createProduct(array $input): array
    {
        $data    = $this->validate($input);
        $product = $this->repository->create($data);

        return $this->toResponse($product);
    }

    /**
     * @param int $id
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     * @throws ApiException cuando el producto no se encuentra.
     */
    public function updateProduct(int $id, array $input): array
    {
        $data    = $this->validate($input);
        $product = $this->repository->update($id, $data);

        if ($product === null) throw new ApiException('Producto no encontrado', 404);

        return $this->toResponse($product);
    }

    /**
     * @param int $id
     * @return void
     * @throws ApiException cuando el producto no se encuentra.
     */
    public function deleteProduct(int $id): void
    {
        $deleted = $this->repository->delete($id);

        if (!$deleted) throw new ApiException('Producto no encontrado', 404);
    }

    /**
     * @param array<string, mixed> $input
     * @return array{nombre:string,descripcion:string,precio:float}
     * @throws ApiException cuando falla la validación.
     */
    private function validate(array $input): array
    {
        $errors = [];

        $nombre      = isset($input['nombre']) ? trim((string) $input['nombre']) : '';
        $descripcion = isset($input['descripcion']) ? trim((string) $input['descripcion']) : '';
        $precioRaw   = $input['precio'] ?? null;

        if ($nombre === '')               $errors['nombre'] = 'nombre es obligatorio';
        elseif (mb_strlen($nombre) > 255) $errors['nombre'] = 'nombre debe tener 255 caracteres o menos';

        if ($descripcion === '') $errors['descripcion'] = 'descripcion es obligatorio';

        switch (true) {
            case $precioRaw === null:
            case $precioRaw === '':       $errors['precio'] = 'precio es obligatorio'; break;
            case !is_numeric($precioRaw): $errors['precio'] = 'precio debe ser numérico'; break;
            default:
                $precio = (float) $precioRaw;
                if ($precio <= 0) $errors['precio'] = 'precio debe ser mayor que 0';
        }

        if (!empty($errors)) throw new ApiException('Error de validación', 422, $errors);

        return [
            'nombre'      => $nombre,
            'precio'      => round((float) $precioRaw, 2),
            'descripcion' => $descripcion
        ];
    }

    /**
     * @param Product $product
     * @return array<string, mixed>
     */
    private function toResponse(Product $product): array
    {
        $rate      = Env::usdRate();
        $precioArs = $product->precio();
        $precioUsd = $rate > 0 ? round($precioArs / $rate, 2) : 0.0;

        $data               = $product->toArray();
        $data['precio']     = round($precioArs, 2);
        $data['precio_usd'] = $precioUsd;

        return $data;
    }
}
