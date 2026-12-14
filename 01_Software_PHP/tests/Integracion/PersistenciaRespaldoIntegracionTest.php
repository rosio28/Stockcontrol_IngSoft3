<?php
declare(strict_types=1);
namespace StockControl\Tests\Integracion;

use PHPUnit\Framework\TestCase;
use StockControl\Excepciones\StockControlException;
use StockControl\Http\Contenedor;
use StockControl\Tests\Soporte\BaseDatosPrueba;

/** REQ-NF01 (almacenamiento confiable): persistencia tras reabrir conexión, respaldo y restauración. */
final class PersistenciaRespaldoIntegracionTest extends TestCase
{
    private Contenedor $c;

    protected function setUp(): void { $this->c = BaseDatosPrueba::contenedor(); }

    protected function tearDown(): void
    {
        $dir = BaseDatosPrueba::config()['app']['dir_respaldos'];
        foreach (glob($dir . '/*') ?: [] as $f) { @unlink($f); }
        @rmdir($dir);
    }

    public function testDatosPersistenAlCerrarYReabrirLaConexion(): void
    {
        $id = $this->c->productos->registrarProducto(['codigo' => 'P-1', 'precio_unitario' => '1.00', 'nombre' => 'Persistente', 'stock' => '9', 'stock_minimo' => '3']);
        $this->c->movimientos->registrarMovimiento(['id_producto' => (string)$id, 'tipo' => 'SALIDA', 'cantidad' => '4']);
        unset($this->c);                                   // se descarta la conexión original
        $nuevo = new Contenedor(BaseDatosPrueba::config(), BaseDatosPrueba::conectar());   // conexión nueva
        $this->assertSame(5, $nuevo->productos->obtenerProducto($id)->stock);
        $this->assertSame(2, $nuevo->movimientos->historial()['total']);
    }

    public function testRespaldoYRestauracionRecuperanElEstado(): void
    {
        $id = $this->c->productos->registrarProducto(['codigo' => 'B-1', 'precio_unitario' => '1.00', 'nombre' => 'Respaldable', 'stock' => '20', 'stock_minimo' => '4', 'id_categoria' => '1']);
        $this->c->movimientos->registrarMovimiento(['id_producto' => (string)$id, 'tipo' => 'SALIDA', 'cantidad' => '5']);
        $archivo = $this->c->respaldos->crearRespaldo();
        // Se altera el estado después del respaldo
        $this->c->movimientos->registrarMovimiento(['id_producto' => (string)$id, 'tipo' => 'SALIDA', 'cantidad' => '10']);
        $this->c->productos->registrarProducto(['codigo' => 'B-2', 'precio_unitario' => '1.00', 'nombre' => 'Posterior', 'stock' => '1', 'stock_minimo' => '1']);
        $this->assertSame(5, $this->c->productos->obtenerProducto($id)->stock);
        $this->c->respaldos->restaurar($archivo);
        $this->assertSame(15, $this->c->productos->obtenerProducto($id)->stock);
        $this->assertSame(1, $this->c->productos->consultarExistencias(['activos' => true])['total']);
        $this->assertSame(2, $this->c->movimientos->historial()['total']);
        // las secuencias quedan consistentes: se puede seguir operando
        $this->c->productos->registrarProducto(['codigo' => 'B-3', 'precio_unitario' => '1.00', 'nombre' => 'Tras restaurar', 'stock' => '2', 'stock_minimo' => '1']);
        $this->assertSame(2, $this->c->productos->consultarExistencias(['activos' => true])['total']);
    }

    public function testRestaurarRechazaNombresMaliciososOInexistentes(): void
    {
        foreach (['../../etc/passwd', 'respaldo_x.json', 'respaldo_20250101_000000_abcd.json'] as $n) {
            try { $this->c->respaldos->restaurar($n); $this->assertTrue(false, $n); }
            catch (StockControlException) { $this->assertTrue(true); }
        }
    }
}
