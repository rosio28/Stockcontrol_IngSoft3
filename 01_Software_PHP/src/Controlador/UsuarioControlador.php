<?php
declare(strict_types=1);
namespace StockControl\Controlador;

use StockControl\Excepciones\StockControlException;
use StockControl\Http\Sesion;

/** Gestión de usuarios y roles (solo administrador). */
final class UsuarioControlador extends Controlador
{
    public function listar(): void
    {
        $this->html('usuarios/index', ['usuarios' => $this->c->usuarios->listar(), 'actual' => Sesion::usuario()->id], 'usuarios');
    }

    public function nuevo(): void { $this->formulario(null, ['rol' => 'ENCARGADO'], []); }

    public function crear(): void
    {
        $this->exigirCsrf();
        try {
            $this->c->usuarios->crear($_POST);
            Sesion::flash('ok', 'Usuario creado.');
            $this->redirigir('/usuarios');
        } catch (StockControlException $e) {
            $this->formulario(null, $_POST, self::errores($e) ?: ['_' => $e->getMessage()]);
        }
    }

    public function editar(int $id): void
    {
        $u = $this->c->usuarios->obtener($id) ?? throw new \StockControl\Excepciones\ProductoNoEncontradoException();
        $this->formulario($u, ['nombre_usuario' => $u->nombreUsuario, 'nombre_completo' => $u->nombreCompleto, 'rol' => $u->rol->value, 'activo' => $u->activo ? '1' : ''], []);
    }

    public function actualizar(int $id): void
    {
        $this->exigirCsrf();
        try {
            $this->c->usuarios->editar($id, $_POST, Sesion::usuario()->id);
            Sesion::flash('ok', 'Usuario actualizado.');
            $this->redirigir('/usuarios');
        } catch (StockControlException $e) {
            $u = $this->c->usuarios->obtener($id) ?? throw new \StockControl\Excepciones\ProductoNoEncontradoException();
            $this->formulario($u, $_POST + ['nombre_usuario' => $u->nombreUsuario], self::errores($e) ?: ['_' => $e->getMessage()]);
        }
    }

    public function cambiarEstado(int $id): void
    {
        $this->exigirCsrf();
        try {
            $activo = ($_POST['activo'] ?? '') === '1';
            $this->c->usuarios->cambiarEstado($id, $activo, Sesion::usuario()->id);
            Sesion::flash('ok', $activo ? 'Usuario activado.' : 'Usuario desactivado.');
        } catch (StockControlException $e) {
            Sesion::flash('error', $e->getMessage());
        }
        $this->redirigir('/usuarios');
    }

    public function eliminar(int $id): void
    {
        $this->exigirCsrf();
        try {
            $this->c->usuarios->eliminar($id, Sesion::usuario()->id);
            Sesion::flash('ok', 'Usuario eliminado.');
        } catch (StockControlException $e) {
            Sesion::flash('error', $e->getMessage());
        }
        $this->redirigir('/usuarios');
    }

    /** @param array<string,mixed> $datos @param array<string,string> $errores */
    private function formulario(?\StockControl\Dominio\Usuario $u, array $datos, array $errores): void
    {
        $this->html('usuarios/formulario', ['u' => $u, 'd' => $datos, 'errores' => $errores], 'usuarios');
    }
}
