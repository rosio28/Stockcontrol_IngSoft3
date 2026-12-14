<?php
declare(strict_types=1);
namespace StockControl\Excepciones;

final class CodigoDuplicadoException extends StockControlException
{
    public function __construct(string $mensaje = 'Ya existe un producto con ese código.') { parent::__construct($mensaje); }
}
