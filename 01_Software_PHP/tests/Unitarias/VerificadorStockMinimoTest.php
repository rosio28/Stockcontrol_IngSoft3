<?php
declare(strict_types=1);
namespace StockControl\Tests\Unitarias;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use StockControl\Dominio\EstadoStock;
use StockControl\Servicio\VerificadorStockMinimo;

final class VerificadorStockMinimoTest extends TestCase
{
    /** @return array<string,array{int,int,bool,string,?EstadoStock}> */
    public static function casos(): array
    {
        return [
            'stock -1 (min 5) invalido'     => [-1, 5, false, 'STOCK_INVALIDO', null],
            'minimo -1 invalido'            => [3, -1, false, 'MINIMO_INVALIDO', null],
            'stock 0 (min 5) AGOTADO'       => [0, 5, true, 'OK', EstadoStock::AGOTADO],
            'stock 1 (min 5) BAJO'          => [1, 5, true, 'OK', EstadoStock::BAJO],
            'stock 4 (min 5) BAJO'          => [4, 5, true, 'OK', EstadoStock::BAJO],
            'stock 5 (min 5) BAJO (igual)'  => [5, 5, true, 'OK', EstadoStock::BAJO],
            'stock 6 (min 5) NORMAL'        => [6, 5, true, 'OK', EstadoStock::NORMAL],
            'stock 0 (min 0) AGOTADO'       => [0, 0, true, 'OK', EstadoStock::AGOTADO],
            'stock 1 (min 0) NORMAL'        => [1, 0, true, 'OK', EstadoStock::NORMAL],
        ];
    }

    #[DataProvider('casos')]
    public function testVerificar(int $stock, int $min, bool $valido, string $codigo, ?EstadoStock $estado): void
    {
        $r = VerificadorStockMinimo::verificar($stock, $min);
        $this->assertSame($valido, $r->valido);
        $this->assertSame($codigo, $r->codigo);
        $this->assertSame($estado, $r->estado);
    }
}
