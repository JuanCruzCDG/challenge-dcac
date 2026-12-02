<?php

declare(strict_types=1);

namespace App\Core;

final class Response
{
    /**
     * Envía una respuesta JSON con el código de estado HTTP dado.
     *
     * @param mixed $data
     * @param int $status
     */
    public static function json($data, int $status = 200): void
    {
        http_response_code($status);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
