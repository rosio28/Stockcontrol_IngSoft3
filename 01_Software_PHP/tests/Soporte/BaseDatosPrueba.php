<?php
declare(strict_types=1);
namespace StockControl\Tests\Soporte;

use PDO;
use StockControl\Config\Database;
use StockControl\Http\Contenedor;

/** Utilidad para pruebas de integración: BD aislada (SC_TEST_DB_*), esquema recargado en cada prueba. */
final class BaseDatosPrueba
{
    /** @return array<string,mixed> */
    public static function config(): array
    {
        return [
            'db' => [
                'host' => getenv('SC_TEST_DB_HOST') ?: '127.0.0.1', 'port' => getenv('SC_TEST_DB_PORT') ?: '5433',
                'name' => getenv('SC_TEST_DB_NAME') ?: 'stockcontrol_test', 'user' => getenv('SC_TEST_DB_USER') ?: 'stockcontrol',
                'password' => getenv('SC_TEST_DB_PASS') ?: 'stockcontrol',
            ],
            'app' => ['dir_respaldos' => sys_get_temp_dir() . '/sc_respaldos_test_' . getmypid()],
        ];
    }

    public static function conectar(): PDO { return Database::conectar(self::config()['db']); }

    public static function reiniciar(PDO $pdo): void
    {
        $pdo->exec(file_get_contents(__DIR__ . '/../../../03_Base_de_Datos_PostgreSQL/01_schema.sql'));
        $pdo->exec("INSERT INTO categorias (nombre) VALUES ('Papelería'), ('Escritura')");
    }

    public static function contenedor(): Contenedor
    {
        $pdo = self::conectar();
        self::reiniciar($pdo);
        return new Contenedor(self::config(), $pdo);
    }
}
