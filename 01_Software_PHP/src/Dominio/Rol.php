<?php
declare(strict_types=1);
namespace StockControl\Dominio;

/** Roles del sistema (control de acceso por rol). */
enum Rol: string
{
    case ADMINISTRADOR = 'ADMINISTRADOR';
    case ENCARGADO = 'ENCARGADO';

    public function etiqueta(): string
    {
        return match ($this) { self::ADMINISTRADOR => 'Administrador', self::ENCARGADO => 'Encargado de almacén' };
    }
}
