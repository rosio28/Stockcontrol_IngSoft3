<?php
declare(strict_types=1);
namespace StockControl\Dominio;

final class Usuario
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $nombreUsuario,
        public readonly string $nombreCompleto,
        public readonly Rol $rol,
        public readonly bool $activo = true,
        public readonly ?string $claveHash = null,
        public readonly ?string $creado = null,
    ) {}

    /** @param array<string,mixed> $f */
    public static function desdeFila(array $f): self
    {
        return new self((int)$f['id_usuario'], (string)$f['nombre_usuario'], (string)$f['nombre_completo'],
                        Rol::from((string)$f['rol']), (bool)$f['activo'], (string)$f['clave_hash'], (string)$f['creado']);
    }
}
