<?php
declare(strict_types=1);

namespace Zi;

use PDO;

final class Database
{
    private ?PDO $connection = null;

    public function __construct(private readonly Config $config) {}

    public function connect(): PDO
    {
        $c = $this->config;
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $c->get('DB_HOST', '127.0.0.1'), (int) $c->get('DB_PORT', '3306'), $c->get('DB_NAME'));
        return $this->connection ??= new PDO($dsn, $c->get('DB_USER'), $c->get('DB_PASSWORD'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
}
