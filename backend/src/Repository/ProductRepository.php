<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Product;
use PDO;

final class ProductRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * @return Product[]
     */
    public function findAll(): array
    {
        $stmt = $this->db->query('SELECT id, nombre, descripcion, precio, created_at, updated_at FROM productos ORDER BY id DESC');
        $rows = $stmt ? $stmt->fetchAll() : [];
        return array_map(fn(array $row) => Product::fromRow($row), $rows);
    }

    public function findById(int $id): ?Product
    {
        $stmt = $this->db->prepare('SELECT id, nombre, descripcion, precio, created_at, updated_at FROM productos WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? Product::fromRow($row) : null;
    }

    /**
     * @param array{nombre:string,descripcion:string,precio:float} $data
     */
    public function create(array $data): Product
    {
        $stmt = $this->db->prepare(
            'INSERT INTO productos (nombre, descripcion, precio, created_at, updated_at) VALUES (:nombre, :descripcion, :precio, NOW(), NOW())'
        );
        $stmt->execute([
            'nombre' => $data['nombre'],
            'descripcion' => $data['descripcion'],
            'precio' => $data['precio'],
        ]);

        $id = (int) $this->db->lastInsertId();
        $product = $this->findById($id);
        if ($product === null) {
            throw new \RuntimeException('Failed to load created product');
        }
        return $product;
    }

    /**
     * @param array{nombre:string,descripcion:string,precio:float} $data
     */
    public function update(int $id, array $data): ?Product
    {
        $existing = $this->findById($id);
        if ($existing === null) {
            return null;
        }

        $stmt = $this->db->prepare(
            'UPDATE productos SET nombre = :nombre, descripcion = :descripcion, precio = :precio, updated_at = NOW() WHERE id = :id'
        );
        $stmt->execute([
            'id' => $id,
            'nombre' => $data['nombre'],
            'descripcion' => $data['descripcion'],
            'precio' => $data['precio'],
        ]);

        return $this->findById($id);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM productos WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }
}
