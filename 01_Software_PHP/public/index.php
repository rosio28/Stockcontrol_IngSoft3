<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

// Con el servidor integrado de PHP: servir archivos estáticos directamente.
if (PHP_SAPI === 'cli-server') {
    $ruta = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($ruta !== '/' && is_file(__DIR__ . $ruta)) { return false; }
}
$cfg = require __DIR__ . '/../config/config.php';
(new StockControl\Http\Aplicacion($cfg))->ejecutar($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
