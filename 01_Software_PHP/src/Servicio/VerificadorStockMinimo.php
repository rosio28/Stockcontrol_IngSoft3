<?php
declare(strict_types=1);
namespace StockControl\Servicio;

use StockControl\Dominio\EstadoStock;
use StockControl\Dominio\ResultadoVerificacion;

/**
 * MÓDULO 2 (obligatorio ENT-08): verificación de stock mínimo.
 * Equivalente académico en Java: VerificacionStockMinimo.java.
 *   stock = 0                  -> AGOTADO
 *   0 < stock <= stock_minimo  -> BAJO
 *   stock > stock_minimo       -> NORMAL
 */
final class VerificadorStockMinimo
{
    public static function verificar(int $stock, int $stockMinimo): ResultadoVerificacion
    {
        if ($stock < 0) {                                         // D1
            return ResultadoVerificacion::error('STOCK_INVALIDO');
        }
        if ($stockMinimo < 0) {                                   // D2
            return ResultadoVerificacion::error('MINIMO_INVALIDO');
        }
        if ($stock === 0) {                                       // D3
            return ResultadoVerificacion::estado(EstadoStock::AGOTADO);
        }
        if ($stock <= $stockMinimo) {                             // D4
            return ResultadoVerificacion::estado(EstadoStock::BAJO);
        }
        return ResultadoVerificacion::estado(EstadoStock::NORMAL);
    }
}
