<?php
declare(strict_types=1);
namespace StockControl\Dominio;

/** Clasificación del stock (regla de negocio RGN-01). */
enum EstadoStock: string
{
    case AGOTADO = 'AGOTADO';
    case BAJO    = 'BAJO';
    case NORMAL  = 'NORMAL';
}
