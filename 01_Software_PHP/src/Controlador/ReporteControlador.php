<?php
declare(strict_types=1);
namespace StockControl\Controlador;

use StockControl\Servicio\ReporteServicio;

final class ReporteControlador extends Controlador
{
    public function index(): void
    {
        $estado = (string)($_GET['estado'] ?? '');
        $filas = $this->c->reportes->filasInventario(['estado' => $estado, 'activos' => true]);
        $this->html('reportes/index', ['ind' => $this->c->reportes->indicadores(), 'filas' => array_slice($filas, 1), 'estado' => $estado], 'reportes');
    }

    public function inventarioCsv(): void
    {
        $estado = (string)($_GET['estado'] ?? '');
        $this->csv('inventario.csv', ReporteServicio::aCsv($this->c->reportes->filasInventario(['estado' => $estado, 'activos' => true])));
    }
}
