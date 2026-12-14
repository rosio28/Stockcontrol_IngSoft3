<?php
declare(strict_types=1);
namespace StockControl\Excepciones;

final class StockInsuficienteException extends StockControlException
{
    public function __construct(string $mensaje = 'Stock insuficiente para la salida solicitada.') { parent::__construct($mensaje); }
}
