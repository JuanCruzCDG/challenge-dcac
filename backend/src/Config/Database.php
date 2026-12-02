<?php

declare(strict_types=1);

namespace App\Config;

use PDO;
use PDOException;
use App\Core\ApiException;

final class Database
{
    private static ?Database $instance = null;
    private PDO $connection;

    /**
     * Establece la conexión PDO singleton a la base de datos MySQL.
     *
     * @throws ApiException cuando falla la conexión.
     */
    private function __construct()
    {
        $host    = Env::get('DB_HOST',    '127.0.0.1'   );
        $port    = Env::get('DB_PORT',    '3306'        );
        $db      = Env::get('DB_NAME',    'productos_db');
        $user    = Env::get('DB_USER',    'root'        );
        $pass    = Env::get('DB_PASS',    ''            );
        $charset = Env::get('DB_CHARSET', 'utf8mb4'     );

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $host, $port, $db, $charset);

        try {
            $this->connection = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $exception) {
            throw new ApiException('Error de conexión a la base de datos', 500, ['reason' => $exception->getMessage()]);
        }
    }

    /**
     * Devuelve la instancia singleton de Database, inicializándola en la primera llamada.
     *
     * @return self
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) self::$instance = new self();

        return self::$instance;
    }

    /**
     * Devuelve la instancia activa de la conexión PDO.
     *
     * @return PDO
     */
    public function connection(): PDO { return $this->connection; }
}
