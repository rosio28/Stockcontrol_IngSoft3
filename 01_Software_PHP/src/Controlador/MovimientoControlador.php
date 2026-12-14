<?php
declare(strict_types=1);
namespace StockControl\Controlador;

use StockControl\Excepciones\StockControlException;
use StockControl\Http\Sesion;

final class MovimientoControlador extends Controlador
{
    public function nuevo(): void
    {
        $this->formulario([ 'id_producto' => (string)($_GET['producto'] ?? ''), 'tipo' => (string)($_GET['tipo'] ?? 'ENTRADA'), 'cantidad' => '', 'motivo' => ''], []);
    }

    public function registrar(): void
    {
        $this->exigirCsrf();
        try {
            $codigo = trim((string)($_POST['codigo_producto'] ?? ''));
            if ($codigo !== '') { $_POST['id_producto'] = (string)$this->c->productos->idPorCodigo($codigo); }
            $m = $this->c->movimientos->registrarMovimiento($_POST, Sesion::usuario()?->id);
            Sesion::flash('ok', sprintf('%s registrada: stock %d → %d.', ucfirst(strtolower($m->tipo->value)), $m->stockAnterior, $m->stockResultante));
            $this->redirigir('/movimientos/nuevo');
        } catch (StockControlException $e) {
            $this->formulario($_POST, self::errores($e) ?: ['_' => $e->getMessage()]);
        }
    }

    /** @param array<string,mixed> $datos @param array<string,string> $errores */
    private function formulario(array $datos, array $errores): void
    {
        $this->html('movimientos/formulario', [
            'm' => $datos, 'errores' => $errores,
            'productos' => $this->c->productos->consultarExistencias(['activos' => true], 1, 5000)['items'],
            'recientes' => $this->c->movimientos->historial([], 1, 5)['items'],
        ], 'movimientos');
    }
}
