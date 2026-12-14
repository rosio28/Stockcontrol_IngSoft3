<?php
declare(strict_types=1);
namespace StockControl\Repositorio;

use PDO;
use StockControl\Dominio\Producto;

final class ProductoRepositorio
{
    private const SELECT = 'SELECT p.*, c.nombre AS categoria FROM productos p LEFT JOIN categorias c ON c.id_categoria = p.id_categoria';
    /** Expresión SQL equivalente a VerificadorStockMinimo (usada solo para filtrar en la BD). */
    private const ESTADO_SQL = "CASE WHEN p.stock = 0 THEN 'AGOTADO' WHEN p.stock <= p.stock_minimo THEN 'BAJO' ELSE 'NORMAL' END";

    public function __construct(private readonly PDO $pdo) {}

    /** @param array<string,mixed> $d datos validados */
    public function insertar(array $d): int
    {
        $st = $this->pdo->prepare(
            'INSERT INTO productos (codigo, nombre, descripcion, id_categoria, precio_unitario, stock, stock_minimo)
             VALUES (:codigo, :nombre, :descripcion, :id_categoria, :precio, :stock, :minimo) RETURNING id_producto');
        $st->execute([
            ':codigo' => $d['codigo'], ':nombre' => $d['nombre'], ':descripcion' => $d['descripcion'],
            ':id_categoria' => $d['id_categoria'], ':precio' => $d['precio_unitario'],
            ':stock' => $d['stock'], ':minimo' => $d['stock_minimo'],
        ]);
        return (int)$st->fetchColumn();
    }

    /** @param array<string,mixed> $d */
    public function actualizarDatos(int $id, array $d): void
    {
        $st = $this->pdo->prepare(
            'UPDATE productos SET codigo=:codigo, nombre=:nombre, descripcion=:descripcion, id_categoria=:id_categoria,
                    precio_unitario=:precio, stock_minimo=:minimo, actualizado_en=now() WHERE id_producto=:id');
        $st->execute([
            ':codigo' => $d['codigo'], ':nombre' => $d['nombre'], ':descripcion' => $d['descripcion'],
            ':id_categoria' => $d['id_categoria'], ':precio' => $d['precio_unitario'],
            ':minimo' => $d['stock_minimo'], ':id' => $id,
        ]);
    }

    public function actualizarStock(int $id, int $nuevoStock): void
    {
        $st = $this->pdo->prepare('UPDATE productos SET stock=:s, actualizado_en=now() WHERE id_producto=:id');
        $st->execute([':s' => $nuevoStock, ':id' => $id]);
    }

    /** Existe otro producto con el mismo nombre (sin distinguir mayúsculas ni espacios extremos). */
    public function existeNombre(string $nombre, ?int $excluirId = null): bool
    {
        $st = $this->pdo->prepare('SELECT 1 FROM productos WHERE lower(btrim(nombre)) = lower(btrim(:n)) AND id_producto <> :id LIMIT 1');
        $st->execute([':n' => $nombre, ':id' => $excluirId ?? 0]);
        return (bool)$st->fetchColumn();
    }

    public function contarMovimientos(int $id): int
    {
        $st = $this->pdo->prepare('SELECT count(*) FROM movimientos WHERE id_producto = :id');
        $st->execute([':id' => $id]);
        return (int)$st->fetchColumn();
    }

    /** Elimina el producto y su movimiento inicial (única huella permitida). */
    public function eliminar(int $id): void
    {
        $this->pdo->prepare('DELETE FROM movimientos WHERE id_producto = :id')->execute([':id' => $id]);
        $this->pdo->prepare('DELETE FROM productos WHERE id_producto = :id')->execute([':id' => $id]);
    }

    public function cambiarActivo(int $id, bool $activo): void
    {
        $st = $this->pdo->prepare('UPDATE productos SET activo=:a, actualizado_en=now() WHERE id_producto=:id');
        $st->bindValue(':a', $activo, PDO::PARAM_BOOL);
        $st->bindValue(':id', $id, PDO::PARAM_INT);
        $st->execute();
    }

    public function buscarPorId(int $id, bool $bloquear = false): ?Producto
    {
        $sql = $bloquear
            ? 'SELECT p.*, NULL::varchar AS categoria FROM productos p WHERE p.id_producto = :id FOR UPDATE'
            : self::SELECT . ' WHERE p.id_producto = :id';
        $st = $this->pdo->prepare($sql);
        $st->execute([':id' => $id]);
        $f = $st->fetch();
        return $f ? Producto::desdeFila($f) : null;
    }

    public function buscarPorCodigo(string $codigo): ?Producto
    {
        $st = $this->pdo->prepare(self::SELECT . ' WHERE p.codigo = :c');
        $st->execute([':c' => $codigo]);
        $f = $st->fetch();
        return $f ? Producto::desdeFila($f) : null;
    }

    /**
     * @param array{q?:string,categoria?:int|string|null,estado?:string,activos?:bool} $f
     * @return array{0:string,1:array<string,mixed>}
     */
    private function where(array $f): array
    {
        $w = []; $p = [];
        if (($f['activos'] ?? true) === true) { $w[] = 'p.activo = TRUE'; }
        if (!empty($f['q'])) {
            $w[] = '(lower(p.nombre) LIKE :q OR lower(p.codigo) LIKE :q)';
            $p[':q'] = '%' . mb_strtolower(str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], (string)$f['q'])) . '%';
        }
        if (!empty($f['categoria']) && ctype_digit((string)$f['categoria'])) {
            $w[] = 'p.id_categoria = :cat'; $p[':cat'] = (int)$f['categoria'];
        }
        if (!empty($f['estado']) && in_array($f['estado'], ['AGOTADO', 'BAJO', 'NORMAL'], true)) {
            $w[] = self::ESTADO_SQL . ' = :estado'; $p[':estado'] = $f['estado'];
        }
        return [$w ? ' WHERE ' . implode(' AND ', $w) : '', $p];
    }

    /** @param array<string,mixed> $filtros @return list<Producto> */
    public function listar(array $filtros = [], ?int $limite = 25, int $offset = 0): array
    {
        [$where, $params] = $this->where($filtros);
        $sql = self::SELECT . $where . ' ORDER BY lower(p.codigo), p.id_producto' . ($limite !== null ? ' LIMIT :lim OFFSET :off' : '');
        $st = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) { $st->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR); }
        if ($limite !== null) { $st->bindValue(':lim', $limite, PDO::PARAM_INT); $st->bindValue(':off', $offset, PDO::PARAM_INT); }
        $st->execute();
        return array_map([Producto::class, 'desdeFila'], $st->fetchAll());
    }

    /** @param array<string,mixed> $filtros */
    public function contar(array $filtros = []): int
    {
        [$where, $params] = $this->where($filtros);
        $st = $this->pdo->prepare('SELECT count(*) FROM productos p' . $where);
        foreach ($params as $k => $v) { $st->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR); }
        $st->execute();
        return (int)$st->fetchColumn();
    }

    /** @return array{total:int,unidades:int,valor:string,agotados:int,bajos:int,normales:int} */
    public function resumen(): array
    {
        $sql = "SELECT count(*) AS total, COALESCE(sum(stock),0) AS unidades,
                       COALESCE(sum(stock * precio_unitario),0)::numeric(14,2) AS valor,
                       count(*) FILTER (WHERE stock = 0) AS agotados,
                       count(*) FILTER (WHERE stock > 0 AND stock <= stock_minimo) AS bajos,
                       count(*) FILTER (WHERE stock > stock_minimo) AS normales
                FROM productos WHERE activo = TRUE";
        $f = $this->pdo->query($sql)->fetch();
        return ['total' => (int)$f['total'], 'unidades' => (int)$f['unidades'], 'valor' => (string)$f['valor'],
                'agotados' => (int)$f['agotados'], 'bajos' => (int)$f['bajos'], 'normales' => (int)$f['normales']];
    }
}
