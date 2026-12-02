<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

class ApiException extends RuntimeException
{
    private ?array $details;

    /**
     * @param array<string, mixed>|null $details
     */
    public function __construct(string $message, int $statusCode = 400, ?array $details = null)
    {
        parent::__construct($message, $statusCode);

        $this->details = $details;
    }

    /**
     * Devuelve el código de estado HTTP de la excepción.
     *
     * @return int
     */
    public function getStatusCode(): int
    {
        return (int) $this->getCode();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getDetails(): ?array
    {
        return $this->details;
    }
}
