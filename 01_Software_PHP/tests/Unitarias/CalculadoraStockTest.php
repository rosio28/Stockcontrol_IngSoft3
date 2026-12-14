<?php
declare(strict_types=1);
namespace StockControl\Tests\Unitarias;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use StockControl\Servicio\CalculadoraStock;

/** Caja blanca del módulo PHP (espejo del módulo Java): un caso por camino independiente + límites. */
final class CalculadoraStockTest extends TestCase
{
    /** @return array<string,array{int,string,int,bool,string,int}> */
    public static function caminos(): array
    {
        $M = CalculadoraStock::STOCK_MAXIMO;
        return [
            'C1 stock actual negativo'        => [-1, 'ENTRADA', 5, false, 'STOCK_ACTUAL_INVALIDO', -1],
            'C2 cantidad cero'                => [10, 'ENTRADA', 0, false, 'CANTIDAD_INVALIDA', -1],
            'C2b cantidad negativa'           => [10, 'SALIDA', -3, false, 'CANTIDAD_INVALIDA', -1],
            'C3 entrada excede maximo'        => [$M, 'ENTRADA', 1, false, 'STOCK_EXCEDIDO', -1],
            'C4 entrada valida'               => [10, 'ENTRADA', 5, true, 'OK', 15],
            'C5 salida mayor al stock'        => [10, 'SALIDA', 11, false, 'STOCK_INSUFICIENTE', -1],
            'C6 salida valida'                => [10, 'SALIDA', 4, true, 'OK', 6],
            'C7 tipo invalido'                => [10, 'AJUSTE', 1, false, 'TIPO_INVALIDO', -1],
            'L1 salida exacta deja cero'      => [10, 'SALIDA', 10, true, 'OK', 0],
            'L2 entrada llega justo al maximo' => [$M - 1, 'ENTRADA', 1, true, 'OK', $M],
            'L3 entrada sobre stock cero'     => [0, 'ENTRADA', 1, true, 'OK', 1],
            'L4 salida sobre stock cero'      => [0, 'SALIDA', 1, false, 'STOCK_INSUFICIENTE', -1],
            'L5 tipo en minusculas es invalido' => [10, 'entrada', 1, false, 'TIPO_INVALIDO', -1],
        ];
    }

    #[DataProvider('caminos')]
    public function testActualizarStock(int $stock, string $tipo, int $cant, bool $valido, string $codigo, int $nuevo): void
    {
        $r = CalculadoraStock::actualizarStock($stock, $tipo, $cant);
        $this->assertSame($valido, $r->valido);
        $this->assertSame($codigo, $r->codigo);
        $this->assertSame($nuevo, $r->nuevoStock);
    }
}
