<?php
declare(strict_types=1);
namespace StockControl\Controlador;

use StockControl\Servicio\ReporteServicio;

final class HistorialControlador extends Controlador
{
    /** @return array<string,string> */
    private function filtros(): array
    {
        return ['id_producto' => (string)($_GET['producto'] ?? ''), 'tipo' => (string)($_GET['tipo'] ?? ''),
                'desde' => (string)($_GET['desde'] ?? ''), 'hasta' => (string)($_GET['hasta'] ?? '')];
    }

    public function index(): void
    {
        $f = $this->filtros();
        $this->html('historial/index', [
            'res' => $this->c->movimientos->historial($f, (int)($_GET['pagina'] ?? 1)), 'f' => $f,
            'productos' => $this->c->productos->consultarExistencias(['activos' => false], 1, 5000)['items'],
        ], 'historial');
    }

    public function exportar(): void
    {
        $this->csv('historial_movimientos.csv', ReporteServicio::aCsv($this->c->reportes->filasMovimientos($this->filtros())));
    }
}
