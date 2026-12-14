<?php
declare(strict_types=1);
namespace StockControl\Excepciones;

final class ValidacionException extends StockControlException
{
    /** @param array<string,string> $errores campo => mensaje */
    public function __construct(public readonly array $errores)
    {
        parent::__construct(implode(' ', $errores));
    }
}
