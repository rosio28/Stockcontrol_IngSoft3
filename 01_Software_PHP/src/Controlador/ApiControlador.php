<?php
declare(strict_types=1);
namespace StockControl\Controlador;

/** Endpoint JSON de existencias (búsqueda en vivo y mediciones de rendimiento). */
final class ApiControlador extends Controlador
{
    public function existencias(): void
    {
        $res = $this->c->productos->consultarExistencias([
            'q' => trim((string)($_GET['q'] ?? '')), 'estado' => (string)($_GET['estado'] ?? ''), 'activos' => true,
        ], (int)($_GET['pagina'] ?? 1), min(100, max(1, (int)($_GET['limite'] ?? 25))));
        $items = array_map(static fn(array $i) => [
            'id' => $i['producto']->id, 'codigo' => $i['producto']->codigo, 'nombre' => $i['producto']->nombre,
            'stock' => $i['producto']->stock, 'stock_minimo' => $i['producto']->stockMinimo, 'estado' => $i['estado']->value,
        ], $res['items']);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['total' => $res['total'], 'pagina' => $res['pagina'], 'items' => $items], JSON_UNESCAPED_UNICODE);
    }
}
