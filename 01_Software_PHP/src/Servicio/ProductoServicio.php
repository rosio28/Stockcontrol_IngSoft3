<?php
declare(strict_types=1);
namespace StockControl\Servicio;

use PDO;
use PDOException;
use StockControl\Dominio\EstadoStock;
use StockControl\Dominio\Movimiento;
use StockControl\Dominio\Producto;
use StockControl\Dominio\TipoMovimiento;
use StockControl\Excepciones\CodigoDuplicadoException;
use StockControl\Excepciones\ProductoNoEncontradoException;
use StockControl\Excepciones\StockControlException;
use StockControl\Excepciones\ValidacionException;
use StockControl\Repositorio\CategoriaRepositorio;
use StockControl\Repositorio\MovimientoRepositorio;
use StockControl\Repositorio\ProductoRepositorio;

/** Registro, edición y consulta de productos (REQ-F01, REQ-F03). */
final class ProductoServicio
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly ProductoRepositorio $productos,
        private readonly MovimientoRepositorio $movimientos,
        private readonly CategoriaRepositorio $categorias,
    ) {}

    /**
     * REQ-F01: registra un producto. Si el stock inicial es > 0 se genera la ENTRADA inicial
     * en la misma transacción (integridad producto–historial).
     * @param array<string,mixed> $datos
     */
    public function registrarProducto(array $datos, ?int $idUsuario = null): int
    {
        $d = Validador::validarProducto($datos, true);
        $this->validarCategoria($d['id_categoria']);
        if ($this->productos->buscarPorCodigo($d['codigo']) !== null) {
            throw new CodigoDuplicadoException();
        }
        $this->exigirNombreUnico($d['nombre'], null);
        $this->pdo->beginTransaction();
        try {
            $inicial = $d['stock'];
            $d['stock'] = $inicial;
            $id = $this->productos->insertar($d);
            if ($inicial > 0) {
                $this->movimientos->insertar(new Movimiento(null, $id, TipoMovimiento::ENTRADA, $inicial, 0, $inicial, 'Stock inicial', null, $idUsuario));
            }
            $this->pdo->commit();
            return $id;
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            if ($e->getCode() === '23505') { throw new CodigoDuplicadoException(); }
            throw $e;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $e;
        }
    }

    /** Edita datos maestros (incluye configuración del stock mínimo). El stock sólo cambia por movimientos. */
    public function editarProducto(int $id, array $datos): void
    {
        $actual = $this->obtenerProducto($id);
        $d = Validador::validarProducto($datos, false);
        $this->validarCategoria($d['id_categoria']);
        $otro = $this->productos->buscarPorCodigo($d['codigo']);
        if ($otro !== null && $otro->id !== $actual->id) { throw new CodigoDuplicadoException(); }
        $this->exigirNombreUnico($d['nombre'], $actual->id);
        try {
            $this->productos->actualizarDatos($id, $d);
        } catch (PDOException $e) {
            if ($e->getCode() === '23505') { throw new CodigoDuplicadoException(); }
            throw $e;
        }
    }

    private function exigirNombreUnico(string $nombre, ?int $excluirId): void
    {
        if ($this->productos->existeNombre($nombre, $excluirId)) {
            throw new \StockControl\Excepciones\ValidacionException(['nombre' => 'Ya existe un producto con ese nombre.']);
        }
    }

    public function cambiarActivo(int $id, bool $activo): void
    {
        $this->obtenerProducto($id);
        $this->productos->cambiarActivo($id, $activo);
    }

    public function obtenerProducto(int $id): Producto
    {
        return $this->productos->buscarPorId($id) ?? throw new ProductoNoEncontradoException();
    }

    /**
     * REQ-F03: consulta de existencias con búsqueda, filtros y estado calculado.
     * @param array<string,mixed> $filtros
     * @return array{items:list<array{producto:Producto,estado:EstadoStock}>,total:int,pagina:int,paginas:int}
     */
    public function consultarExistencias(array $filtros = [], int $pagina = 1, int $porPagina = 25): array
    {
        $pagina = max(1, $pagina);
        $total = $this->productos->contar($filtros);
        $filas = $this->productos->listar($filtros, $porPagina, ($pagina - 1) * $porPagina);
        $items = array_map(fn(Producto $p) => ['producto' => $p, 'estado' => self::estadoDe($p)], $filas);
        return ['items' => $items, 'total' => $total, 'pagina' => $pagina, 'paginas' => max(1, (int)ceil($total / $porPagina))];
    }

    /** Estado del producto aplicando el módulo VerificadorStockMinimo (única fuente de la regla). */
    public static function estadoDe(Producto $p): EstadoStock
    {
        $r = VerificadorStockMinimo::verificar($p->stock, $p->stockMinimo);
        return $r->estado ?? throw new \LogicException('Datos de stock inconsistentes: ' . $r->codigo);
    }

    /** Resuelve el id de un producto a partir de su código (para formularios que admiten escribirlo). */
    public function idPorCodigo(string $codigo): int
    {
        $p = $this->productos->buscarPorCodigo(trim($codigo)) ?? throw new ProductoNoEncontradoException();
        return $p->id;
    }

    /** Elimina un producto registrado por error: solo si no tiene más movimientos que el inicial. */
    public function eliminar(int $id): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->productos->buscarPorId($id, true) ?? throw new ProductoNoEncontradoException();
            if ($this->productos->contarMovimientos($id) > 1) {
                throw new StockControlException('No se puede eliminar: el producto tiene movimientos de stock. Desactívelo para conservar el historial.');
            }
            $this->productos->eliminar($id);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $e;
        }
    }

    /** @return list<array{id_categoria:int,nombre:string}> */
    public function categorias(): array { return $this->categorias->listar(); }

    public function crearCategoria(string $nombre): int
    {
        $nombre = trim($nombre);
        if ($nombre === '' || mb_strlen($nombre) > 60) {
            throw new ValidacionException(['nombre' => 'El nombre de la categoría es obligatorio (máx. 60).']);
        }
        try { return $this->categorias->insertar($nombre); }
        catch (PDOException $e) {
            if ($e->getCode() === '23505') { throw new ValidacionException(['nombre' => 'La categoría ya existe.']); }
            throw $e;
        }
    }

    private function validarCategoria(?int $idCategoria): void
    {
        if ($idCategoria !== null && !$this->categorias->existe($idCategoria)) {
            throw new ValidacionException(['id_categoria' => 'La categoría seleccionada no existe.']);
        }
    }
}
