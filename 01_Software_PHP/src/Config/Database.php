<?php
declare(strict_types=1);
namespace StockControl\Config;

use PDO;

/** Fábrica de conexión PDO a PostgreSQL. */
final class Database
{
    /** @param array{host:string,port:string,name:string,user:string,password:string} $cfg */
    public static function conectar(array $cfg): PDO
    {
        $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $cfg['host'], $cfg['port'], $cfg['name']);
        return new PDO($dsn, $cfg['user'], $cfg['password'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
}
