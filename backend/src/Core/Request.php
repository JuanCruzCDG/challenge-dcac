<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    private ?array $body;
    private string $path;
    private array  $query;
    private string $method;
    private array  $params = [];

    public function __construct()
    {
        $uri          = $_SERVER['REQUEST_URI'] ?? '/';
        $path         = parse_url($uri, PHP_URL_PATH);
        $this->path   = is_string($path) ? rtrim($path, '/') : '/';
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        if ($this->path === '') $this->path = '/';

        $this->query = $_GET;
        $this->body  = $this->parseBody();
    }

    /**
     * @return string
     */
    public function method(): string
    {
        return $this->method;
    }

    /**
     * @return string
     */
    public function path(): string
    {
        return $this->path;
    }

    /**
     * @return array<string, mixed>
     */
    public function query(): array
    {
        return $this->query;
    }

    /**
     * @return array<string, mixed>
     */
    public function body(): array
    {
        return $this->body ?? [];
    }

    /**
     * @param array $params
     */
    public function setParams(array $params): void
    {
        $this->params = $params;
    }

    /**
     * @param string $key
     * @return string|null
     */
    public function param(string $key): ?string
    {
        return $this->params[$key] ?? null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function parseBody(): ?array
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';
        $raw         = file_get_contents('php://input');

        if ($raw === false || trim($raw) === '') return [];

        if (stripos($contentType, 'application/json') !== false) {
            $decoded = json_decode($raw, true);

            if (json_last_error() !== JSON_ERROR_NONE) throw new ApiException('Cuerpo JSON inválido', 400);
            
            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }
}
