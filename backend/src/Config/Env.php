<?php

declare(strict_types=1);

namespace App\Config;

use App\Core\ApiException;

final class Env
{
    private static bool $loaded = false;

    public static function load(string $path): void
    {
        if (self::$loaded || !is_file($path) || !is_readable($path)) {
            self::$loaded = true;
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            self::$loaded = true;
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || strpos($line, '=') === false) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            $value = trim($value, "\"'");
            if ($key === '') {
                continue;
            }
            if (getenv($key) === false && !isset($_ENV[$key])) {
                putenv($key . '=' . $value);
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
            }
        }

        self::$loaded = true;
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        if ($value === false || $value === null || $value === '') {
            return $default;
        }
        return (string) $value;
    }

    public static function require(string $key): string
    {
        $value = self::get($key);
        if ($value === null) {
            throw new ApiException("Missing required environment variable: {$key}", 500);
        }
        return $value;
    }

    public static function usdRate(): float
    {
        $raw = self::require('PRECIO_USD');
        $normalized = str_replace(',', '.', $raw);
        if (!is_numeric($normalized)) {
            throw new ApiException('PRECIO_USD must be numeric', 500);
        }
        $rate = (float) $normalized;
        if ($rate <= 0) {
            throw new ApiException('PRECIO_USD must be greater than 0', 500);
        }
        return $rate;
    }
}
