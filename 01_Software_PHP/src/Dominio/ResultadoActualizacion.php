<?php
declare(strict_types=1);
namespace StockControl\Dominio;

/** Resultado de aplicar una entrada/salida sobre un stock. */
final class ResultadoActualizacion
{
    private function __construct(
        public readonly bool $valido,
        public readonly string $codigo,
        public readonly int $nuevoStock,
    ) {}

    public static function ok(int $nuevoStock): self { return new self(true, 'OK', $nuevoStock); }
    public static function error(string $codigo): self { return new self(false, $codigo, -1); }
}
