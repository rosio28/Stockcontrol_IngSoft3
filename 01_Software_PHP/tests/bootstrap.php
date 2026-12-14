<?php
declare(strict_types=1);
/**
 * Arranque de pruebas. Si PHPUnit está instalado (composer install) se usa su TestCase;
 * si no, se usa un TestCase mínimo compatible (Soporte/CasoMinimo.php) con el ejecutor tests/ejecutar.php.
 */
require __DIR__ . '/../src/bootstrap.php';
if (is_file(__DIR__ . '/../vendor/autoload.php')) { require __DIR__ . '/../vendor/autoload.php'; }
require __DIR__ . '/Soporte/CasoMinimo.php';
if (!class_exists(\PHPUnit\Framework\TestCase::class)) {
    class_alias(\StockControl\Tests\Soporte\CasoMinimo::class, \PHPUnit\Framework\TestCase::class);
}
spl_autoload_register(static function (string $c): void {
    $p = 'StockControl\\Tests\\';
    if (strncmp($c, $p, strlen($p)) === 0) {
        $f = __DIR__ . '/' . str_replace('\\', '/', substr($c, strlen($p))) . '.php';
        if (is_file($f)) { require $f; }
    }
});
