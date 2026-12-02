<?php

declare(strict_types=1);

namespace App\Config;

use App\Core\ApiException;

final class Env
{
    private static bool $loaded = false;

    /**
     * Carga las variables de entorno desde un archivo .env.
     *
     * @param string $path Ruta del archivo .env.
     */
    public static function load(string $path): void
    {
        if (self::$loaded || !is_file($path) || !is_readable($path)) { self::$loaded = true; return; }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if ($lines === false) { self::$loaded = true; return; }

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#') || strpos($line, '=') === false) continue;

            [$key, $value] = explode('=', $line, 2);
            $key   = trim($key);
            $value = trim($value);
            $value = trim($value, "\"'");

            if ($key === '')  continue;

            if (getenv($key) === false && !isset($_ENV[$key])) {
                putenv($key . '=' . $value);
                $_ENV[$key]    = $value;
                $_SERVER[$key] = $value;
            }
        }

        self::$loaded = true;
    }

    /**
     * Devuelve el valor de una variable de entorno, o el valor por defecto si no está definida.
     *
     * @param string $key
     * @param string|null $default
     * @return string|null
     */
    public static function get(string $key, ?string $default = null): ?string
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        if ($value === false || $value === null || $value === '') return $default;

        return (string) $value;
    }

    /**
     * Devuelve el valor de una variable de entorno requerida.
     *
     * @param string $key
     * @return string
     * @throws ApiException cuando la variable falta.
     */
    public static function require(string $key): string
    {
        $value = self::get($key);

        if ($value === null) throw new ApiException("Falta la variable de entorno requerida: {$key}", 500);

        return $value;
    }

    /**
     * Devuelve el tipo de cambio USD desde la variable de entorno PRECIO_USD.
     *
     * @return float
     * @throws ApiException cuando la variable falta, no es numérica o no es mayor que 0.
     */
    public static function usdRate(): float
    {
        $raw        = self::require('PRECIO_USD');
        $normalized = str_replace(',', '.', $raw);

        if (!is_numeric($normalized)) throw new ApiException('PRECIO_USD debe ser numérico', 500);

        $rate = (float) $normalized;

        if ($rate <= 0) throw new ApiException('PRECIO_USD debe ser mayor que 0', 500);

        return $rate;
    }
}
