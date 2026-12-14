<?php
declare(strict_types=1);
/** Autocargador PSR-4 mínimo (permite ejecutar sin `composer install`). */
spl_autoload_register(static function (string $clase): void {
    $prefijo = 'StockControl\\';
    if (strncmp($clase, $prefijo, strlen($prefijo)) !== 0) { return; }
    $ruta = __DIR__ . '/' . str_replace('\\', '/', substr($clase, strlen($prefijo))) . '.php';
    if (is_file($ruta)) { require $ruta; }
});
