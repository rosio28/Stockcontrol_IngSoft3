<?php
declare(strict_types=1);
namespace StockControl\Servicio;

use PDO;
use StockControl\Dominio\Movimiento;
use StockControl\Dominio\TipoMovimiento;
use StockControl\Excepciones\ProductoNoEncontradoException;
use StockControl\Excepciones\StockControlException;
use StockControl\Excepciones\StockInsuficienteException;
use StockControl\Excepciones\ValidacionException;
use StockControl\Repositorio\MovimientoRepositorio;
use StockControl\Repositorio\ProductoRepositorio;

/** Actualización de stock mediante entradas y salidas (REQ-F02). */
final class MovimientoServicio
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly ProductoRepositorio $productos,
        private readonly MovimientoRepositorio $movimientos,
    ) {}

    /**
     * Registra una entrada o salida. Transaccional: bloquea la fila del producto (FOR UPDATE),
     * aplica CalculadoraStock::actualizarStock, actualiza el stock y registra el movimiento.
     * @param array<string,mixed> $datos id_producto, tipo, cantidad, motivo
     */
    public function registrarMovimiento(array $datos, ?int $idUsuario = null): Movimiento
    {
        $d = Validador::validarMovimiento($datos);
        $this->pdo->beginTransaction();
        try {
            $producto = $this->productos->buscarPorId($d['id_producto'], true)
                ?? throw new ProductoNoEncontradoException();
            $res = CalculadoraStock::actualizarStock($producto->stock, $d['tipo'], $d['cantidad']);
            if (!$res->valido) { throw self::excepcionPara($res->codigo); }

            $mov = new Movimiento(null, $producto->id, TipoMovimiento::from($d['tipo']), $d['cantidad'],
                                  $producto->stock, $res->nuevoStock, $d['motivo'], null, $idUsuario);
            $this->productos->actualizarStock($producto->id, $res->nuevoStock);
            $id = $this->movimientos->insertar($mov);
            $this->pdo->commit();
            return new Movimiento($id, $mov->idProducto, $mov->tipo, $mov->cantidad, $mov->stockAnterior, $mov->stockResultante, $mov->motivo, null, $idUsuario);
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $e;
        }
    }

    /** Traduce el código del módulo de cálculo a una excepción de negocio. */
    public static function excepcionPara(string $codigo): StockControlException
    {
        return match ($codigo) {
            'STOCK_INSUFICIENTE'    => new StockInsuficienteException(),
            'STOCK_EXCEDIDO'        => new ValidacionException(['cantidad' => 'La entrada excede el stock máximo permitido (' . CalculadoraStock::STOCK_MAXIMO . ').']),
            'CANTIDAD_INVALIDA'     => new ValidacionException(['cantidad' => 'La cantidad debe ser mayor que cero.']),
            'TIPO_INVALIDO'         => new ValidacionException(['tipo' => 'Tipo de movimiento no válido.']),
            default                 => new StockControlException('Stock almacenado inconsistente (' . $codigo . ').'),
        };
    }

    /** @param array<string,mixed> $filtros @return array{items:list<array<string,mixed>>,total:int,pagina:int,paginas:int} */
    public function historial(array $filtros = [], int $pagina = 1, int $porPagina = 25): array
    {
        $pagina = max(1, $pagina);
        $total = $this->movimientos->contar($filtros);
        $items = $this->movimientos->listar($filtros, $porPagina, ($pagina - 1) * $porPagina);
        return ['items' => $items, 'total' => $total, 'pagina' => $pagina, 'paginas' => max(1, (int)ceil($total / $porPagina))];
    }
}
