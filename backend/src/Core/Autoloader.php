<?php

declare(strict_types=1);

namespace App\Core;

final class Autoloader
{
    /**
     * Registra el autoload PSR-4 para el espacio de nombres App.
     *
     * @param string $baseDir
     */
    public static function register(string $baseDir): void
    {
        spl_autoload_register(function (string $class) use ($baseDir): void {
            $prefix = 'App\\';

            if (strncmp($prefix, $class, strlen($prefix)) !== 0) return;

            $relative = substr($class, strlen($prefix));
            $file     = rtrim($baseDir, '/\\') .
                        DIRECTORY_SEPARATOR .
                        str_replace('\\', DIRECTORY_SEPARATOR, $relative) .
                        '.php';

            if (is_file($file)) require_once $file;
        });
    }
}
