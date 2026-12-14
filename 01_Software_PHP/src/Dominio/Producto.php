<?php
declare(strict_types=1);
namespace StockControl\Dominio;

final class Producto
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $codigo,
        public readonly string $nombre,
        public readonly ?string $descripcion,
        public readonly ?int $idCategoria,
        public readonly float $precioUnitario,
        public readonly int $stock,
        public readonly int $stockMinimo,
        public readonly bool $activo = true,
        public readonly ?string $categoria = null,
    ) {}

    /** @param array<string,mixed> $f */
    public static function desdeFila(array $f): self
    {
        return new self(
            (int)$f['id_producto'], (string)$f['codigo'], (string)$f['nombre'],
            $f['descripcion'] !== null ? (string)$f['descripcion'] : null,
            $f['id_categoria'] !== null ? (int)$f['id_categoria'] : null,
            (float)$f['precio_unitario'], (int)$f['stock'], (int)$f['stock_minimo'],
            (bool)$f['activo'], $f['categoria'] ?? null,
        );
    }
}
