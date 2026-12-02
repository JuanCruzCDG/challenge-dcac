<?php

declare(strict_types=1);

namespace App\Entity;

final class Product
{
    private ?int    $id;
    private string  $nombre;
    private string  $descripcion;
    private float   $precio;
    private ?string $createdAt;
    private ?string $updatedAt;

    /**
     * @param int|null $id
     * @param string $nombre
     * @param float $precio
     * @param string $descripcion
     * @param string|null $createdAt
     * @param string|null $updatedAt
     */
    public function __construct(
        ?int    $id,
        string  $nombre,
        float   $precio,
        string  $descripcion,
        ?string $createdAt = null,
        ?string $updatedAt = null
    ) {
        $this->id          = $id;
        $this->nombre      = $nombre;
        $this->precio      = $precio;
        $this->descripcion = $descripcion;
        $this->createdAt   = $createdAt;
        $this->updatedAt   = $updatedAt;
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
                isset($row['id'])         ?    (int) $row['id']         : null,
            (string) ($row['nombre']      ?? ''),
             (float) ($row['precio']      ??  0),
            (string) ($row['descripcion'] ?? ''),
                isset($row['created_at']) ? (string) $row['created_at'] : null,
                isset($row['updated_at']) ? (string) $row['updated_at'] : null
        );
    }

    /**
     * @return int|null
     */
    public function id(): ?int
    {
        return $this->id;
    }

    /**
     * @return string
     */
    public function nombre(): string
    {
        return $this->nombre;
    }

    /**
     * @return string
     */
    public function descripcion(): string
    {
        return $this->descripcion;
    }

    /**
     * @return float
     */
    public function precio(): float
    {
        return $this->precio;
    }

    /**
     * @return string|null
     */
    public function createdAt(): ?string
    {
        return $this->createdAt;
    }

    /**
     * @return string|null
     */
    public function updatedAt(): ?string
    {
        return $this->updatedAt;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id'          => $this->id,
            'nombre'      => $this->nombre,
            'descripcion' => $this->descripcion,
            'precio'      => round($this->precio, 2),
            'created_at'  => $this->createdAt,
            'updated_at'  => $this->updatedAt,
        ];
    }
}
