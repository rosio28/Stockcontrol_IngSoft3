<?php
declare(strict_types=1);
namespace StockControl\Dominio;

enum TipoMovimiento: string
{
    case ENTRADA = 'ENTRADA';
    case SALIDA  = 'SALIDA';
}
