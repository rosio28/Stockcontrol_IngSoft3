<?php
declare(strict_types=1);
namespace StockControl\Dominio;

/** Resultado de clasificar un stock frente a su mínimo. */
final class ResultadoVerificacion
{
    private function __construct(
        public readonly bool $valido,
        public readonly string $codigo,
        public readonly ?EstadoStock $estado,
    ) {}

    public static function estado(EstadoStock $e): self { return new self(true, 'OK', $e); }
    public static function error(string $codigo): self { return new self(false, $codigo, null); }
}
