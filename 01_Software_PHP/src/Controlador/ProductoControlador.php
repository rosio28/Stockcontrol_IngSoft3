<?php
declare(strict_types=1);
namespace StockControl\Controlador;

use StockControl\Excepciones\StockControlException;
use StockControl\Http\Sesion;

final class ProductoControlador extends Controlador
{
    public function listar(): void
    {
        $f = [
            'q' => trim((string)($_GET['q'] ?? '')), 'categoria' => (string)($_GET['categoria'] ?? ''),
            'estado' => (string)($_GET['estado'] ?? ''), 'activos' => ($_GET['inactivos'] ?? '') !== '1',
        ];
        $res = $this->c->productos->consultarExistencias($f, (int)($_GET['pagina'] ?? 1));
        $this->html('productos/listado', ['res' => $res, 'f' => $f, 'categorias' => $this->c->productos->categorias()], 'productos');
    }

    public function nuevo(): void
    {
        $this->html('productos/formulario', [
            'p' => ['stock_minimo' => (string)$this->c->configuracion->stockMinimoDefecto(), 'stock' => '0', 'precio_unitario' => '0'],
            'errores' => [], 'id' => null, 'categorias' => $this->c->productos->categorias(),
        ], 'productos');
    }

    public function crear(): void
    {
        $this->exigirCsrf();
        try {
            $id = $this->c->productos->registrarProducto($_POST, Sesion::usuario()?->id);
            Sesion::flash('ok', 'Producto registrado correctamente.');
            $this->redirigir('/productos');
        } catch (StockControlException $e) {
            $this->html('productos/formulario', [
                'p' => $_POST, 'errores' => self::errores($e) ?: ['_' => $e->getMessage()], 'id' => null,
                'categorias' => $this->c->productos->categorias(),
            ], 'productos');
        }
    }

    public function editar(int $id): void
    {
        $p = $this->c->productos->obtenerProducto($id);
        $this->html('productos/formulario', [
            'p' => ['codigo' => $p->codigo, 'nombre' => $p->nombre, 'descripcion' => $p->descripcion, 'id_categoria' => $p->idCategoria,
                    'precio_unitario' => number_format($p->precioUnitario, 2, '.', ''), 'stock' => $p->stock, 'stock_minimo' => $p->stockMinimo],
            'errores' => [], 'id' => $id, 'categorias' => $this->c->productos->categorias(),
        ], 'productos');
    }

    public function actualizar(int $id): void
    {
        $this->exigirCsrf();
        try {
            $this->c->productos->editarProducto($id, $_POST);
            Sesion::flash('ok', 'Producto actualizado correctamente.');
            $this->redirigir('/productos');
        } catch (StockControlException $e) {
            $this->html('productos/formulario', [
                'p' => $_POST + ['stock' => ''], 'errores' => self::errores($e) ?: ['_' => $e->getMessage()], 'id' => $id,
                'categorias' => $this->c->productos->categorias(),
            ], 'productos');
        }
    }

    public function eliminar(int $id): void
    {
        $this->exigirCsrf();
        try {
            $this->c->productos->eliminar($id);
            Sesion::flash('ok', 'Producto eliminado.');
        } catch (\StockControl\Excepciones\StockControlException $e) {
            Sesion::flash('error', $e->getMessage());
        }
        $this->redirigir('/productos');
    }

    public function cambiarEstado(int $id): void
    {
        $this->exigirCsrf();
        $activo = ($_POST['activo'] ?? '') === '1';
        $this->c->productos->cambiarActivo($id, $activo);
        Sesion::flash('ok', $activo ? 'Producto reactivado.' : 'Producto desactivado (su historial se conserva).');
        $this->redirigir('/productos');
    }
}
