<?php
declare(strict_types=1);
namespace StockControl\Tests\Unitarias;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use StockControl\Excepciones\ValidacionException;
use StockControl\Servicio\{ReporteServicio, Validador};

final class ValidadorTest extends TestCase
{
    /** @return array<string,array{array<string,mixed>}> */
    public static function productosInvalidos(): array
    {
        $ok = ['codigo' => 'A-1', 'nombre' => 'Lápiz', 'stock' => '3', 'stock_minimo' => '2', 'precio_unitario' => '1.50'];
        return [
            'codigo vacio'          => [array_merge($ok, ['codigo' => ''])],
            'codigo con espacios'   => [array_merge($ok, ['codigo' => 'A 1'])],
            'codigo muy largo'      => [array_merge($ok, ['codigo' => str_repeat('A', 31)])],
            'nombre vacio'          => [array_merge($ok, ['nombre' => '   '])],
            'stock negativo'        => [array_merge($ok, ['stock' => '-1'])],
            'stock decimal'         => [array_merge($ok, ['stock' => '2.5'])],
            'stock texto'           => [array_merge($ok, ['stock' => 'abc'])],
            'minimo vacio'          => [array_merge($ok, ['stock_minimo' => ''])],
            'minimo negativo'       => [array_merge($ok, ['stock_minimo' => '-2'])],
            'precio negativo'       => [array_merge($ok, ['precio_unitario' => '-1'])],
            'precio 3 decimales'    => [array_merge($ok, ['precio_unitario' => '1.234'])],
        ];
    }

    /** @param array<string,mixed> $datos */
    #[DataProvider('productosInvalidos')]
    public function testProductoInvalidoSeRechaza(array $datos): void
    {
        $this->expectException(ValidacionException::class);
        Validador::validarProducto($datos);
    }

    public function testProductoValidoSeNormaliza(): void
    {
        $r = Validador::validarProducto(['codigo' => ' pap-001 ', 'nombre' => ' Resma ', 'stock' => '', 'stock_minimo' => '5', 'precio_unitario' => '42,5', 'id_categoria' => '2']);
        $this->assertSame('PAP-001', $r['codigo']);
        $this->assertSame('Resma', $r['nombre']);
        $this->assertSame(0, $r['stock']);
        $this->assertSame('42.5', $r['precio_unitario']);
        $this->assertSame(2, $r['id_categoria']);
    }

    /** @return array<string,array{array<string,mixed>}> */
    public static function movimientosInvalidos(): array
    {
        $ok = ['id_producto' => '1', 'tipo' => 'ENTRADA', 'cantidad' => '5'];
        return [
            'sin producto'      => [array_merge($ok, ['id_producto' => ''])],
            'tipo invalido'     => [array_merge($ok, ['tipo' => 'AJUSTE'])],
            'cantidad cero'     => [array_merge($ok, ['cantidad' => '0'])],
            'cantidad negativa' => [array_merge($ok, ['cantidad' => '-4'])],
            'cantidad decimal'  => [array_merge($ok, ['cantidad' => '1.5'])],
            'cantidad texto'    => [array_merge($ok, ['cantidad' => 'x'])],
            'sobre el limite'   => [array_merge($ok, ['cantidad' => (string)(Validador::CANTIDAD_MAXIMA_MOVIMIENTO + 1)])],
        ];
    }

    /** @param array<string,mixed> $datos */
    #[DataProvider('movimientosInvalidos')]
    public function testMovimientoInvalidoSeRechaza(array $datos): void
    {
        $this->expectException(ValidacionException::class);
        Validador::validarMovimiento($datos);
    }

    public function testMovimientoLimiteSuperiorValido(): void
    {
        $r = Validador::validarMovimiento(['id_producto' => '3', 'tipo' => 'salida', 'cantidad' => (string)Validador::CANTIDAD_MAXIMA_MOVIMIENTO]);
        $this->assertSame('SALIDA', $r['tipo']);
        $this->assertSame(Validador::CANTIDAD_MAXIMA_MOVIMIENTO, $r['cantidad']);
    }

    public function testCsvNeutralizaFormulas(): void
    {
        $csv = ReporteServicio::aCsv([['a', '=SUMA(A1)', 5], ['+cmd', 'ok', 'x,y']]);
        $this->assertStringContainsString("'=SUMA(A1)", $csv);
        $this->assertStringContainsString("'+cmd", $csv);
        $this->assertStringContainsString('"x,y"', $csv);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
    }
}
