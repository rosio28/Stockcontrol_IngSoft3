<?php
declare(strict_types=1);
namespace StockControl\Controlador;

final class AlertaControlador extends Controlador
{
    public function index(): void
    {
        $this->html('alertas/index', ['alertas' => $this->c->alertas->generarAlertas()], 'alertas');
    }
}
