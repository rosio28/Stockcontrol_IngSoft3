<?php
declare(strict_types=1);
namespace StockControl\Servicio;

use StockControl\Dominio\EstadoStock;
use StockControl\Dominio\Producto;
use StockControl\Repositorio\ProductoRepositorio;

/** Generación de alertas de stock mínimo (REQ-F04). */
final class AlertaServicio
{
    public function __construct(private readonly ProductoRepositorio $productos) {}

    /**
     * Productos activos en estado AGOTADO o BAJO (AGOTADO primero, luego por menor stock).
     * @return list<array{producto:Producto,estado:EstadoStock,faltante:int}>
     */
    public function generarAlertas(): array
    {
        $alertas = [];
        // La BD preselecciona AGOTADO/BAJO (eficiencia); el estado definitivo lo fija el módulo VerificadorStockMinimo.
        $candidatos = array_merge(
            $this->productos->listar(['activos' => true, 'estado' => 'AGOTADO'], null),
            $this->productos->listar(['activos' => true, 'estado' => 'BAJO'], null),
        );
        foreach ($candidatos as $p) {
            $estado = ProductoServicio::estadoDe($p);
            if ($estado === EstadoStock::NORMAL) { continue; }
            $alertas[] = ['producto' => $p, 'estado' => $estado, 'faltante' => max(0, $p->stockMinimo - $p->stock)];
        }
        usort($alertas, static fn(array $a, array $b): int =>
            [$a['estado'] === EstadoStock::AGOTADO ? 0 : 1, $a['producto']->stock, $a['producto']->nombre]
            <=> [$b['estado'] === EstadoStock::AGOTADO ? 0 : 1, $b['producto']->stock, $b['producto']->nombre]);
        return $alertas;
    }
}
