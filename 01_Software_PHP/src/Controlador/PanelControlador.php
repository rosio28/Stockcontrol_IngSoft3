<?php
declare(strict_types=1);
namespace StockControl\Controlador;

final class PanelControlador extends Controlador
{
    public function index(): void
    {
        $this->html('panel/index', [
            'ind'     => $this->c->reportes->indicadores(),
            'alertas' => array_slice($this->c->alertas->generarAlertas(), 0, 5),
            'ultimos' => $this->c->movimientos->historial([], 1, 6)['items'],
        ], 'panel');
    }
}
