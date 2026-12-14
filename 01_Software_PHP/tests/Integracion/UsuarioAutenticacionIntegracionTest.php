<?php
declare(strict_types=1);
namespace StockControl\Tests\Integracion;

use PHPUnit\Framework\TestCase;
use StockControl\Dominio\Rol;
use StockControl\Excepciones\{StockControlException, ValidacionException};
use StockControl\Http\Contenedor;
use StockControl\Tests\Soporte\BaseDatosPrueba;

/** Autenticación, roles y gestión de usuarios (control de acceso). */
final class UsuarioAutenticacionIntegracionTest extends TestCase
{
    private Contenedor $c;
    private int $idAdmin;

    protected function setUp(): void
    {
        $this->c = BaseDatosPrueba::contenedor();
        $this->idAdmin = $this->c->usuarios->crear(['nombre_usuario' => 'admin', 'nombre_completo' => 'Admin', 'rol' => 'ADMINISTRADOR', 'clave' => 'admin123', 'clave2' => 'admin123']);
        $this->c->usuarios->crear(['nombre_usuario' => 'encargado', 'nombre_completo' => 'Encargado', 'rol' => 'ENCARGADO', 'clave' => 'encargado123', 'clave2' => 'encargado123']);
    }

    public function testAutenticaConCredencialesCorrectasYDevuelveElRol(): void
    {
        $u = $this->c->usuarios->autenticar('admin', 'admin123');
        $this->assertNotNull($u);
        $this->assertSame(Rol::ADMINISTRADOR, $u->rol);
        $this->assertSame(Rol::ENCARGADO, $this->c->usuarios->autenticar('encargado', 'encargado123')->rol);
    }

    public function testRechazaClaveIncorrectaUsuarioInexistenteYVacios(): void
    {
        $this->assertNull($this->c->usuarios->autenticar('admin', 'otra'));
        $this->assertNull($this->c->usuarios->autenticar('fantasma', 'admin123'));
        $this->assertNull($this->c->usuarios->autenticar('', ''));
    }

    public function testElNombreDeUsuarioNoDistingueMayusculas(): void
    {
        $this->assertNotNull($this->c->usuarios->autenticar('ADMIN', 'admin123'));
    }

    public function testCuentaDesactivadaNoPuedeIngresar(): void
    {
        $id = $this->c->usuarios->autenticar('encargado', 'encargado123')->id;
        $this->c->usuarios->cambiarEstado($id, false, $this->idAdmin);
        $this->assertNull($this->c->usuarios->autenticar('encargado', 'encargado123'));
        $this->c->usuarios->cambiarEstado($id, true, $this->idAdmin);
        $this->assertNotNull($this->c->usuarios->autenticar('encargado', 'encargado123'));
    }

    public function testLaContrasenaSeGuardaConHashNoEnTextoPlano(): void
    {
        $h = $this->c->usuarios->obtener($this->idAdmin)->claveHash;
        $this->assertTrue($h !== 'admin123' && password_verify('admin123', $h));
    }

    public function testCrearUsuarioValidaCampos(): void
    {
        foreach ([
            ['nombre_usuario' => 'ab', 'nombre_completo' => 'X', 'rol' => 'ENCARGADO', 'clave' => '123456', 'clave2' => '123456'],        // nombre corto
            ['nombre_usuario' => 'Mayus', 'nombre_completo' => 'X', 'rol' => 'ENCARGADO', 'clave' => '123456', 'clave2' => '123456'],     // mayúsculas
            ['nombre_usuario' => 'nuevo1', 'nombre_completo' => '', 'rol' => 'ENCARGADO', 'clave' => '123456', 'clave2' => '123456'],      // sin nombre
            ['nombre_usuario' => 'nuevo1', 'nombre_completo' => 'X', 'rol' => 'SUPER', 'clave' => '123456', 'clave2' => '123456'],        // rol inválido
            ['nombre_usuario' => 'nuevo1', 'nombre_completo' => 'X', 'rol' => 'ENCARGADO', 'clave' => '123', 'clave2' => '123'],          // clave corta
            ['nombre_usuario' => 'nuevo1', 'nombre_completo' => 'X', 'rol' => 'ENCARGADO', 'clave' => '123456', 'clave2' => '654321'],    // no coincide
        ] as $datos) {
            try { $this->c->usuarios->crear($datos); $this->fail('Debió rechazar: ' . json_encode($datos)); }
            catch (ValidacionException) { $this->assertTrue(true); }
        }
    }

    public function testNoPermiteUsuarioDuplicadoSinDistinguirMayusculas(): void
    {
        $this->expectException(ValidacionException::class);
        $this->c->usuarios->crear(['nombre_usuario' => 'Admin', 'nombre_completo' => 'Otro', 'rol' => 'ENCARGADO', 'clave' => '123456', 'clave2' => '123456']);
    }

    public function testElAdministradorNoPuedeDesactivarseNiQuitarseElRol(): void
    {
        try { $this->c->usuarios->cambiarEstado($this->idAdmin, false, $this->idAdmin); $this->fail('Debió rechazar'); } catch (StockControlException) { $this->assertTrue(true); }
        try { $this->c->usuarios->editar($this->idAdmin, ['nombre_completo' => 'Admin', 'rol' => 'ENCARGADO', 'activo' => '1'], $this->idAdmin); $this->fail('Debió rechazar'); } catch (StockControlException) { $this->assertTrue(true); }
    }

    public function testSiempreDebeQuedarUnAdministradorActivo(): void
    {
        $otro = $this->c->usuarios->crear(['nombre_usuario' => 'admin2', 'nombre_completo' => 'Admin 2', 'rol' => 'ADMINISTRADOR', 'clave' => '123456', 'clave2' => '123456']);
        $this->c->usuarios->cambiarEstado($this->idAdmin, false, $otro);          // hay otro admin activo: permitido
        $this->expectException(StockControlException::class);
        $this->c->usuarios->cambiarEstado($otro, false, $this->idAdmin);         // quedaría ninguno: rechazado
    }

    public function testEdicionPuedeRestablecerLaClave(): void
    {
        $id = $this->c->usuarios->autenticar('encargado', 'encargado123')->id;
        $this->c->usuarios->editar($id, ['nombre_completo' => 'Encargado 2', 'rol' => 'ENCARGADO', 'activo' => '1', 'clave' => 'nueva456', 'clave2' => 'nueva456'], $this->idAdmin);
        $this->assertNull($this->c->usuarios->autenticar('encargado', 'encargado123'));
        $this->assertNotNull($this->c->usuarios->autenticar('encargado', 'nueva456'));
    }

    public function testCambioDeClavePropiaExigeLaActual(): void
    {
        try { $this->c->usuarios->cambiarClavePropia($this->idAdmin, 'incorrecta', 'nueva456', 'nueva456'); $this->fail('Debió rechazar'); } catch (ValidacionException) { $this->assertTrue(true); }
        $this->c->usuarios->cambiarClavePropia($this->idAdmin, 'admin123', 'nueva456', 'nueva456');
        $this->assertNotNull($this->c->usuarios->autenticar('admin', 'nueva456'));
    }

    public function testMovimientoYProductoRegistranAlUsuarioResponsable(): void
    {
        $idE = $this->c->usuarios->autenticar('encargado', 'encargado123')->id;
        $p = $this->c->productos->registrarProducto(['codigo' => 'U-1', 'precio_unitario' => '1.00', 'nombre' => 'Con usuario', 'stock' => '5', 'stock_minimo' => '2'], $idE);
        $this->c->movimientos->registrarMovimiento(['id_producto' => (string)$p, 'tipo' => 'SALIDA', 'cantidad' => '1'], $idE);
        $h = $this->c->movimientos->historial([], 1, 10)['items'];
        $this->assertCount(2, $h);
        $this->assertSame('encargado', $h[0]['usuario']);
        $this->assertSame('encargado', $h[1]['usuario']);
    }
}
