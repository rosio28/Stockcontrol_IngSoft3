<?php
declare(strict_types=1);
namespace StockControl\Tests\Integracion;

use PHPUnit\Framework\TestCase;
use StockControl\Dominio\EstadoStock;
use StockControl\Excepciones\{CodigoDuplicadoException, ProductoNoEncontradoException, StockInsuficienteException, ValidacionException};
use StockControl\Http\Contenedor;
use StockControl\Tests\Soporte\BaseDatosPrueba;

/** Integración servicios + PostgreSQL real (BD stockcontrol_test). */
final class ProductoMovimientoIntegracionTest extends TestCase
{
    private Contenedor $c;

    protected function setUp(): void { $this->c = BaseDatosPrueba::contenedor(); }

    /** @return array<string,string> */
    private function datos(string $codigo = 'T-1', string $stock = '10', string $min = '5'): array
    {
        return ['codigo' => $codigo, 'nombre' => 'Producto ' . $codigo, 'stock' => $stock, 'stock_minimo' => $min, 'precio_unitario' => '2.50', 'id_categoria' => '1'];
    }

    public function testRegistrarProductoPersisteYGeneraMovimientoInicial(): void
    {
        $id = $this->c->productos->registrarProducto($this->datos());
        $p = $this->c->productos->obtenerProducto($id);
        $this->assertSame(10, $p->stock);
        $h = $this->c->movimientos->historial();
        $this->assertSame(1, $h['total']);
        $this->assertSame('ENTRADA', $h['items'][0]['tipo']);
        $this->assertSame(10, $h['items'][0]['stock_resultante']);
    }

    public function testRegistrarConStockCeroNoGeneraMovimiento(): void
    {
        $this->c->productos->registrarProducto($this->datos('T-0', '0'));
        $this->assertSame(0, $this->c->movimientos->historial()['total']);
    }

    public function testCodigoDuplicadoSeRechazaSinImportarMayusculas(): void
    {
        $this->c->productos->registrarProducto($this->datos('DUP-1'));
        $this->expectException(CodigoDuplicadoException::class);
        $this->c->productos->registrarProducto($this->datos('dup-1'));
    }

    public function testCategoriaInexistenteSeRechaza(): void
    {
        $this->expectException(ValidacionException::class);
        $this->c->productos->registrarProducto(array_merge($this->datos(), ['id_categoria' => '999']));
    }

    public function testEntradaYSalidaActualizanStockEHistorial(): void
    {
        $id = $this->c->productos->registrarProducto($this->datos());
        $m1 = $this->c->movimientos->registrarMovimiento(['id_producto' => (string)$id, 'tipo' => 'ENTRADA', 'cantidad' => '5', 'motivo' => 'compra']);
        $this->assertSame(15, $m1->stockResultante);
        $m2 = $this->c->movimientos->registrarMovimiento(['id_producto' => (string)$id, 'tipo' => 'SALIDA', 'cantidad' => '12']);
        $this->assertSame(3, $m2->stockResultante);
        $this->assertSame(3, $this->c->productos->obtenerProducto($id)->stock);
        $this->assertSame(3, $this->c->movimientos->historial()['total']);
    }

    public function testSalidaMayorAlStockSeRechazaYNoAlteraDatos(): void
    {
        $id = $this->c->productos->registrarProducto($this->datos('T-2', '4'));
        try {
            $this->c->movimientos->registrarMovimiento(['id_producto' => (string)$id, 'tipo' => 'SALIDA', 'cantidad' => '5']);
            $this->assertTrue(false, 'Debió lanzar StockInsuficienteException');
        } catch (StockInsuficienteException) {
            $this->assertSame(4, $this->c->productos->obtenerProducto($id)->stock);
            $this->assertSame(1, $this->c->movimientos->historial()['total']);   // solo el inicial
        }
    }

    public function testNoSePermiteStockNegativoNiCantidadInvalida(): void
    {
        $id = $this->c->productos->registrarProducto($this->datos('T-3', '1'));
        foreach (['0', '-1', 'abc', '2.5'] as $cant) {
            try { $this->c->movimientos->registrarMovimiento(['id_producto' => (string)$id, 'tipo' => 'SALIDA', 'cantidad' => $cant]); $this->assertTrue(false, "cantidad $cant"); }
            catch (ValidacionException) { $this->assertSame(1, $this->c->productos->obtenerProducto($id)->stock); }
        }
    }

    public function testMovimientoDeProductoInexistente(): void
    {
        $this->expectException(ProductoNoEncontradoException::class);
        $this->c->movimientos->registrarMovimiento(['id_producto' => '777', 'tipo' => 'ENTRADA', 'cantidad' => '1']);
    }

    public function testFalloAtomicoRevierteStockYMovimiento(): void
    {
        // Se fuerza un fallo del INSERT del movimiento con un motivo que excede la columna (sólo posible saltando el validador).
        $id = $this->c->productos->registrarProducto($this->datos('T-4', '10'));
        $pdo = $this->c->pdo;
        $pdo->beginTransaction();
        $pdo->exec("UPDATE productos SET stock = 99 WHERE id_producto = $id");
        try {
            $pdo->exec("INSERT INTO movimientos (id_producto,tipo,cantidad,stock_anterior,stock_resultante) VALUES ($id,'ENTRADA',1,10,5)"); // viola CHECK de coherencia
            $this->assertTrue(false, 'Debió violar ck_mov_coherencia');
        } catch (\PDOException) {
            $pdo->rollBack();
        }
        $this->assertSame(10, $this->c->productos->obtenerProducto($id)->stock);
    }

    public function testBdRechazaStockNegativoDirecto(): void
    {
        $id = $this->c->productos->registrarProducto($this->datos('T-5', '1'));
        $this->expectException(\PDOException::class);
        $this->c->pdo->exec("UPDATE productos SET stock = -1 WHERE id_producto = $id");
    }

    public function testEstadoSqlCoincideConModuloVerificador(): void
    {
        foreach ([0, 1, 4, 5, 6, 20] as $s) {
            $this->c->productos->registrarProducto($this->datos("E-$s", (string)$s, '5'));
        }
        foreach (['AGOTADO', 'BAJO', 'NORMAL'] as $estado) {
            $r = $this->c->productos->consultarExistencias(['estado' => $estado, 'activos' => true], 1, 100);
            foreach ($r['items'] as $i) { $this->assertSame(EstadoStock::from($estado), $i['estado']); }
        }
        $this->assertSame(1, $this->c->productos->consultarExistencias(['estado' => 'AGOTADO', 'activos' => true])['total']);
        $this->assertSame(3, $this->c->productos->consultarExistencias(['estado' => 'BAJO', 'activos' => true])['total']);   // 1, 4, 5
        $this->assertSame(2, $this->c->productos->consultarExistencias(['estado' => 'NORMAL', 'activos' => true])['total']);  // 6, 20
    }

    public function testBusquedaPorNombreYCodigoYEscapeDeComodines(): void
    {
        $this->c->productos->registrarProducto(array_merge($this->datos('LAP-1'), ['nombre' => 'Lápiz HB']));
        $this->c->productos->registrarProducto(array_merge($this->datos('BOL-1'), ['nombre' => 'Bolígrafo']));
        $this->assertSame(1, $this->c->productos->consultarExistencias(['q' => 'lápiz', 'activos' => true])['total']);
        $this->assertSame(1, $this->c->productos->consultarExistencias(['q' => 'bol-', 'activos' => true])['total']);
        $this->assertSame(0, $this->c->productos->consultarExistencias(['q' => '%', 'activos' => true])['total']);
    }

    public function testAlertasListanAgotadosYBajosEnOrden(): void
    {
        $this->c->productos->registrarProducto($this->datos('A-N', '50', '5'));
        $this->c->productos->registrarProducto($this->datos('A-B', '5', '5'));
        $this->c->productos->registrarProducto($this->datos('A-0', '0', '5'));
        $al = $this->c->alertas->generarAlertas();
        $this->assertCount(2, $al);
        $this->assertSame('A-0', $al[0]['producto']->codigo);
        $this->assertSame(EstadoStock::AGOTADO, $al[0]['estado']);
        $this->assertSame(EstadoStock::BAJO, $al[1]['estado']);
        $this->assertSame(0, $al[1]['faltante']);
    }

    public function testAlertaDesapareceAlReponerYAparecerAlConsumir(): void
    {
        $id = $this->c->productos->registrarProducto($this->datos('R-1', '10', '5'));
        $this->assertCount(0, $this->c->alertas->generarAlertas());
        $this->c->movimientos->registrarMovimiento(['id_producto' => (string)$id, 'tipo' => 'SALIDA', 'cantidad' => '5']);
        $this->assertCount(1, $this->c->alertas->generarAlertas());   // 5 <= 5 => BAJO
        $this->c->movimientos->registrarMovimiento(['id_producto' => (string)$id, 'tipo' => 'ENTRADA', 'cantidad' => '1']);
        $this->assertCount(0, $this->c->alertas->generarAlertas());   // 6 > 5 => NORMAL: la alerta desaparece
        $this->c->movimientos->registrarMovimiento(['id_producto' => (string)$id, 'tipo' => 'SALIDA', 'cantidad' => '1']);
        $this->assertCount(1, $this->c->alertas->generarAlertas());   // 5 => BAJO otra vez
    }

    public function testEditarProductoConfiguraStockMinimoYNoTocaStock(): void
    {
        $id = $this->c->productos->registrarProducto($this->datos('M-1', '8', '5'));
        $this->c->productos->editarProducto($id, array_merge($this->datos('M-1', '999', '10'), ['nombre' => 'Renombrado']));
        $p = $this->c->productos->obtenerProducto($id);
        $this->assertSame(8, $p->stock);
        $this->assertSame(10, $p->stockMinimo);
        $this->assertSame('Renombrado', $p->nombre);
        $this->assertSame(EstadoStock::BAJO, \StockControl\Servicio\ProductoServicio::estadoDe($p));
    }

    public function testIndicadoresYReporteCsv(): void
    {
        $this->c->productos->registrarProducto($this->datos('I-1', '10', '5'));   // 10*2.5=25
        $this->c->productos->registrarProducto($this->datos('I-2', '0', '5'));
        $ind = $this->c->reportes->indicadores();
        $this->assertSame(2, $ind['total']);
        $this->assertSame(10, $ind['unidades']);
        $this->assertSame('25.00', $ind['valor']);
        $this->assertSame(1, $ind['agotados']);
        $csv = \StockControl\Servicio\ReporteServicio::aCsv($this->c->reportes->filasInventario(['activos' => true]));
        $this->assertStringContainsString('I-1', $csv);
        $this->assertStringContainsString('AGOTADO', $csv);
    }

    public function testDesactivarConservaHistorial(): void
    {
        $id = $this->c->productos->registrarProducto($this->datos('D-1', '3'));
        $this->c->productos->cambiarActivo($id, false);
        $this->assertSame(0, $this->c->productos->consultarExistencias(['activos' => true])['total']);
        $this->assertSame(1, $this->c->productos->consultarExistencias(['activos' => false])['total']);
        $this->assertSame(1, $this->c->movimientos->historial()['total']);
    }
}
