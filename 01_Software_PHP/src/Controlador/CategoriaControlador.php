<?php
declare(strict_types=1);
namespace StockControl\Controlador;

use StockControl\Excepciones\StockControlException;
use StockControl\Http\Sesion;

/** CRUD de categorías (solo administrador). */
final class CategoriaControlador extends Controlador
{
    public function listar(): void
    {
        $this->html('categorias/index', ['categorias' => $this->c->categorias->listar()], 'categorias');
    }

    public function nuevo(): void { $this->formulario(null, [], []); }

    public function crear(): void
    {
        $this->exigirCsrf();
        try {
            $this->c->categorias->crear($_POST);
            Sesion::flash('ok', 'Categoría creada.');
            $this->redirigir('/categorias');
        } catch (StockControlException $e) {
            $this->formulario(null, $_POST, self::errores($e) ?: ['_' => $e->getMessage()]);
        }
    }

    public function editar(int $id): void
    {
        $c = $this->c->categorias->obtener($id) ?? throw new \StockControl\Excepciones\ProductoNoEncontradoException('Categoría no encontrada.');
        $this->formulario($c, ['nombre' => $c['nombre'], 'descripcion' => $c['descripcion'] ?? ''], []);
    }

    public function actualizar(int $id): void
    {
        $this->exigirCsrf();
        try {
            $this->c->categorias->editar($id, $_POST);
            Sesion::flash('ok', 'Categoría actualizada.');
            $this->redirigir('/categorias');
        } catch (StockControlException $e) {
            $c = $this->c->categorias->obtener($id) ?? throw new \StockControl\Excepciones\ProductoNoEncontradoException('Categoría no encontrada.');
            $this->formulario($c, $_POST, self::errores($e) ?: ['_' => $e->getMessage()]);
        }
    }

    public function eliminar(int $id): void
    {
        $this->exigirCsrf();
        try {
            $this->c->categorias->eliminar($id);
            Sesion::flash('ok', 'Categoría eliminada.');
        } catch (StockControlException $e) {
            Sesion::flash('error', $e->getMessage());
        }
        $this->redirigir('/categorias');
    }

    /** @param array<string,mixed>|null $c @param array<string,mixed> $datos @param array<string,string> $errores */
    private function formulario(?array $c, array $datos, array $errores): void
    {
        $this->html('categorias/formulario', ['c' => $c, 'd' => $datos, 'errores' => $errores], 'categorias');
    }
}
