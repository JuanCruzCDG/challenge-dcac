<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    private array $routes = [];

    /**
     * Registra un manejador de ruta para el método HTTP y patrón dados.
     *
     * @param string $method
     * @param string $pattern
     * @param callable $handler
     */
    public function add(string $method, string $pattern, callable $handler): void
    {
        [$regex, $keys] = $this->compile($pattern);
        $this->routes[] = [
            'keys'    => $keys,
            'regex'   => $regex,
            'method'  => strtoupper($method),
            'pattern' => $pattern,
            'handler' => $handler
        ];
    }

    /**
     * Registra una ruta GET.
     *
     * @param string $pattern
     * @param callable $handler
     */
    public function get(string $pattern, callable $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    /**
     * Registra una ruta POST.
     *
     * @param string $pattern
     * @param callable $handler
     */
    public function post(string $pattern, callable $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    /**
     * Registra una ruta PUT.
     *
     * @param string $pattern
     * @param callable $handler
     */
    public function put(string $pattern, callable $handler): void
    {
        $this->add('PUT', $pattern, $handler);
    }

    /**
     * Registra una ruta DELETE.
     *
     * @param string $pattern
     * @param callable $handler
     */
    public function delete(string $pattern, callable $handler): void
    {
        $this->add('DELETE', $pattern, $handler);
    }

    /**
     * Despacha la solicitud al manejador de ruta correspondiente.
     *
     * @param Request $request
     * @throws ApiException cuando la ruta o el método no se encuentran.
     */
    public function dispatch(Request $request): void
    {
        $path          = $request->path();
        $method        = $request->method();
        $methodAllowed = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $matches)) continue;

            if ($route['method'] !== $method) { $methodAllowed = true; continue; }

            $params = [];

            foreach ($route['keys'] as $key) {
                if (isset($matches[$key])) $params[$key] = $matches[$key];
            }

            $request->setParams($params);
            ($route['handler'])($request);

            return;
        }

        if ($methodAllowed) throw new ApiException('Método no permitido', 405);

        throw new ApiException('Ruta no encontrada', 404);
    }

    /**
     * @return array{0:string,1:array<int,string>}
     */
    private function compile(string $pattern): array
    {
        $normalized = '/' . trim($pattern, '/');

        if ($normalized !== '/') $normalized = rtrim($normalized, '/');

        $keys  = [];
        $regex = preg_replace_callback('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', function ($m) use (&$keys) {
            $keys[] = $m[1];
            return '(?P<' . $m[1] . '>[^/]+)';
        }, $normalized);

        return ['#^' . $regex . '$#', $keys];
    }
}
