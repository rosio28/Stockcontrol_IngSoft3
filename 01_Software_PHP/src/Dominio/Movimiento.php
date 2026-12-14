<?php
declare(strict_types=1);
namespace StockControl\Dominio;

final class Movimiento
{
    public function __construct(
        public readonly ?int $id,
        public readonly int $idProducto,
        public readonly TipoMovimiento $tipo,
        public readonly int $cantidad,
        public readonly int $stockAnterior,
        public readonly int $stockResultante,
        public readonly ?string $motivo,
        public readonly ?string $fecha = null,
        public readonly ?int $idUsuario = null,
    ) {}
}
