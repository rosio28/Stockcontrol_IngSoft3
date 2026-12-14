<?php
declare(strict_types=1);
namespace StockControl\Excepciones;

final class ProductoNoEncontradoException extends StockControlException
{
    public function __construct(string $mensaje = 'Producto no encontrado.') { parent::__construct($mensaje); }
}
