<?php
declare(strict_types=1);
namespace StockControl\Servicio;

use StockControl\Dominio\ResultadoActualizacion;

/**
 * MÓDULO 1 (obligatorio ENT-07): actualización de stock.
 * Función pura, sin acceso a datos. Equivalente académico en Java:
 * 07_Pruebas_Caja_Blanca_Java/.../ActualizacionStock.java (mismas reglas y mismo orden de decisiones).
 */
final class CalculadoraStock
{
    public const STOCK_MAXIMO = 10_000_000;
    public const TIPO_ENTRADA = 'ENTRADA';
    public const TIPO_SALIDA  = 'SALIDA';

    public static function actualizarStock(int $stockActual, string $tipo, int $cantidad): ResultadoActualizacion
    {
        if ($stockActual < 0) {                                   // D1
            return ResultadoActualizacion::error('STOCK_ACTUAL_INVALIDO');
        }
        if ($cantidad <= 0) {                                     // D2
            return ResultadoActualizacion::error('CANTIDAD_INVALIDA');
        }
        if ($tipo === self::TIPO_ENTRADA) {                       // D3
            if ($cantidad > self::STOCK_MAXIMO - $stockActual) {  // D4
                return ResultadoActualizacion::error('STOCK_EXCEDIDO');
            }
            $nuevoStock = $stockActual + $cantidad;
        } elseif ($tipo === self::TIPO_SALIDA) {                  // D5
            if ($cantidad > $stockActual) {                       // D6
                return ResultadoActualizacion::error('STOCK_INSUFICIENTE');
            }
            $nuevoStock = $stockActual - $cantidad;
        } else {
            return ResultadoActualizacion::error('TIPO_INVALIDO');
        }
        return ResultadoActualizacion::ok($nuevoStock);
    }
}
