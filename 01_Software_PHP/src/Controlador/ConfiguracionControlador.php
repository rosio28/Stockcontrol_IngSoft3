<?php
declare(strict_types=1);
namespace StockControl\Controlador;

use StockControl\Excepciones\StockControlException;
use StockControl\Http\Sesion;

final class ConfiguracionControlador extends Controlador
{
    public function index(): void
    {
        $this->html('configuracion/index', [
            'minimo' => $this->c->configuracion->stockMinimoDefecto(),
            'categorias' => $this->c->productos->categorias(),
            'respaldos' => $this->c->respaldos->listar(),
        ], 'configuracion');
    }

    public function guardarMinimo(): void
    {
        $this->exigirCsrf();
        $this->ejecutar(fn() => $this->c->configuracion->guardarStockMinimoDefecto((string)($_POST['stock_minimo_defecto'] ?? '')), 'Configuración guardada.');
    }

    public function crearCategoria(): void
    {
        $this->exigirCsrf();
        $this->ejecutar(fn() => $this->c->productos->crearCategoria((string)($_POST['nombre'] ?? '')), 'Categoría creada.');
    }

    public function crearRespaldo(): void
    {
        $this->exigirCsrf();
        $this->ejecutar(function () { $n = $this->c->respaldos->crearRespaldo(); Sesion::flash('ok', "Respaldo creado: $n"); }, null);
    }

    public function restaurar(): void
    {
        $this->exigirCsrf();
        $this->ejecutar(fn() => $this->c->respaldos->restaurar((string)($_POST['archivo'] ?? '')), 'Información restaurada desde el respaldo.');
    }

    private function ejecutar(callable $accion, ?string $ok): never
    {
        try {
            $accion();
            if ($ok !== null) { Sesion::flash('ok', $ok); }
        } catch (StockControlException $e) {
            Sesion::flash('error', $e->getMessage());
        }
        $this->redirigir('/configuracion');
    }
}
