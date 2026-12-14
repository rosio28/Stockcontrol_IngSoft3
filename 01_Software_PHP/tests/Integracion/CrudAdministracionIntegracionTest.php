<?php
declare(strict_types=1);
namespace StockControl\Tests\Integracion;

use PHPUnit\Framework\TestCase;
use StockControl\Excepciones\{StockControlException, ValidacionException};
use StockControl\Http\Contenedor;
use StockControl\Tests\Soporte\BaseDatosPrueba;

/** CRUD completo de categorías y eliminación controlada de productos y usuarios. */
final class CrudAdministracionIntegracionTest extends TestCase
{
    private Contenedor $c;

    protected function setUp(): void { $this->c = BaseDatosPrueba::contenedor(); }

    private function producto(string $cod, ?int $cat = null, string $stock = '4'): int
    {
        return $this->c->productos->registrarProducto(['codigo' => $cod, 'nombre' => 'P ' . $cod, 'id_categoria' => $cat === null ? '' : (string)$cat,
            'precio_unitario' => '5.00', 'stock' => $stock, 'stock_minimo' => '1', 'descripcion' => '']);
    }

    public function testCategoriaCrearConsultarEditarYEliminar(): void
    {
        $id = $this->c->categorias->crear(['nombre' => 'Limpieza', 'descripcion' => 'Aseo']);
        $this->assertSame('Limpieza', $this->c->categorias->obtener($id)['nombre']);
        $this->c->categorias->editar($id, ['nombre' => 'Limpieza general', 'descripcion' => '']);
        $this->assertSame('Limpieza general', $this->c->categorias->obtener($id)['nombre']);
        $this->assertNull($this->c->categorias->obtener($id)['descripcion']);
        $this->c->categorias->eliminar($id);
        $this->assertNull($this->c->categorias->obtener($id));
    }

    public function testCategoriaRechazaNombreVacioYDuplicado(): void
    {
        $this->c->categorias->crear(['nombre' => 'Aseo']);
        try { $this->c->categorias->crear(['nombre' => ' ']); $this->fail(); } catch (ValidacionException $e) { $this->assertTrue(isset($e->errores['nombre'])); }
        try { $this->c->categorias->crear(['nombre' => 'Aseo']); $this->fail(); } catch (ValidacionException $e) { $this->assertSame('La categoría ya existe.', $e->errores['nombre']); }
    }

    public function testNoSeEliminaCategoriaConProductos(): void
    {
        $id = $this->c->categorias->crear(['nombre' => 'Con productos']);
        $this->producto('CAT-1', $id);
        $this->expectException(StockControlException::class);
        $this->c->categorias->eliminar($id);
    }

    public function testProductoSinMasMovimientosQueElInicialSePuedeEliminar(): void
    {
        $id = $this->producto('DEL-1');
        $this->c->productos->eliminar($id);
        $this->assertSame(0, $this->c->movimientos->historial()['total']);
        $this->expectException(\StockControl\Excepciones\ProductoNoEncontradoException::class);
        $this->c->productos->obtenerProducto($id);
    }

    public function testProductoConMovimientosNoSeEliminaYConservaHistorial(): void
    {
        $id = $this->producto('DEL-2');
        $this->c->movimientos->registrarMovimiento(['id_producto' => (string)$id, 'tipo' => 'SALIDA', 'cantidad' => '1', 'motivo' => 'venta']);
        try { $this->c->productos->eliminar($id); $this->fail(); } catch (StockControlException $e) { $this->assertStringContainsString('movimientos', $e->getMessage()); }
        $this->assertSame(2, $this->c->movimientos->historial()['total']);
    }

    public function testUsuarioSinHistorialSeEliminaYConHistorialNo(): void
    {
        $admin = $this->c->usuarios->crear(['nombre_usuario' => 'admin', 'nombre_completo' => 'A', 'rol' => 'ADMINISTRADOR', 'clave' => 'admin123', 'clave2' => 'admin123']);
        $enc = $this->c->usuarios->crear(['nombre_usuario' => 'enc', 'nombre_completo' => 'E', 'rol' => 'ENCARGADO', 'clave' => 'clave123', 'clave2' => 'clave123']);
        $otro = $this->c->usuarios->crear(['nombre_usuario' => 'otro', 'nombre_completo' => 'O', 'rol' => 'ENCARGADO', 'clave' => 'clave123', 'clave2' => 'clave123']);
        $id = $this->producto('U-1');
        $this->c->movimientos->registrarMovimiento(['id_producto' => (string)$id, 'tipo' => 'ENTRADA', 'cantidad' => '2', 'motivo' => 'x'], $enc);
        $this->c->usuarios->eliminar($otro, $admin);
        $this->assertNull($this->c->usuarios->obtener($otro));
        try { $this->c->usuarios->eliminar($enc, $admin); $this->fail(); } catch (StockControlException $e) { $this->assertStringContainsString('movimientos', $e->getMessage()); }
        try { $this->c->usuarios->eliminar($admin, $admin); $this->fail(); } catch (StockControlException $e) { $this->assertStringContainsString('propia', $e->getMessage()); }
    }

    public function testResuelveProductoPorCodigoYRechazaCodigoInexistente(): void
    {
        $id = $this->producto('COD-7');
        $this->assertSame($id, $this->c->productos->idPorCodigo(' COD-7 '));
        $this->expectException(\StockControl\Excepciones\ProductoNoEncontradoException::class);
        $this->c->productos->idPorCodigo('NO-EXISTE-99');
    }

    public function testRechazaPrecioCeroYNombreRepetido(): void
    {
        $base = ['codigo' => 'RV-1', 'nombre' => 'Regla Valida', 'id_categoria' => '', 'precio_unitario' => '3.00', 'stock' => '1', 'stock_minimo' => '1', 'descripcion' => ''];
        $this->c->productos->registrarProducto($base);
        try { $this->c->productos->registrarProducto(array_merge($base, ['codigo' => 'RV-2', 'nombre' => 'otro', 'precio_unitario' => '0'])); $this->fail(); }
        catch (ValidacionException $e) { $this->assertTrue(isset($e->errores['precio_unitario'])); }
        try { $this->c->productos->registrarProducto(array_merge($base, ['codigo' => 'RV-3', 'nombre' => ' REGLA valida '])); $this->fail(); }
        catch (ValidacionException $e) { $this->assertSame('Ya existe un producto con ese nombre.', $e->errores['nombre']); }
    }
}
