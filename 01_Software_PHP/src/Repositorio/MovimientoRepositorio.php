<?php
declare(strict_types=1);
namespace StockControl\Repositorio;

use PDO;
use StockControl\Dominio\Movimiento;

final class MovimientoRepositorio
{
    public function __construct(private readonly PDO $pdo) {}

    public function insertar(Movimiento $m): int
    {
        $st = $this->pdo->prepare(
            'INSERT INTO movimientos (id_producto, tipo, cantidad, stock_anterior, stock_resultante, motivo, id_usuario)
             VALUES (:p, :t, :c, :a, :r, :m, :u) RETURNING id_movimiento');
        $st->execute([':p' => $m->idProducto, ':t' => $m->tipo->value, ':c' => $m->cantidad,
                      ':a' => $m->stockAnterior, ':r' => $m->stockResultante, ':m' => $m->motivo, ':u' => $m->idUsuario]);
        return (int)$st->fetchColumn();
    }

    /**
     * @param array{id_producto?:int|string,tipo?:string,desde?:string,hasta?:string} $f
     * @return array{0:string,1:array<string,mixed>}
     */
    private function where(array $f): array
    {
        $w = []; $p = [];
        if (!empty($f['id_producto']) && ctype_digit((string)$f['id_producto'])) { $w[] = 'm.id_producto = :pid'; $p[':pid'] = (int)$f['id_producto']; }
        if (!empty($f['tipo']) && in_array($f['tipo'], ['ENTRADA', 'SALIDA'], true)) { $w[] = 'm.tipo = :tipo'; $p[':tipo'] = $f['tipo']; }
        if (!empty($f['desde']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['desde'])) { $w[] = 'm.fecha >= :desde'; $p[':desde'] = $f['desde'] . ' 00:00:00'; }
        if (!empty($f['hasta']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['hasta'])) { $w[] = 'm.fecha <= :hasta'; $p[':hasta'] = $f['hasta'] . ' 23:59:59'; }
        return [$w ? ' WHERE ' . implode(' AND ', $w) : '', $p];
    }

    /** @param array<string,mixed> $filtros @return list<array<string,mixed>> */
    public function listar(array $filtros = [], ?int $limite = 25, int $offset = 0): array
    {
        [$where, $params] = $this->where($filtros);
        $sql = 'SELECT m.*, p.codigo, p.nombre AS producto, u.nombre_usuario AS usuario FROM movimientos m JOIN productos p ON p.id_producto = m.id_producto LEFT JOIN usuarios u ON u.id_usuario = m.id_usuario'
             . $where . ' ORDER BY m.fecha DESC, m.id_movimiento DESC' . ($limite !== null ? ' LIMIT :lim OFFSET :off' : '');
        $st = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) { $st->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR); }
        if ($limite !== null) { $st->bindValue(':lim', $limite, PDO::PARAM_INT); $st->bindValue(':off', $offset, PDO::PARAM_INT); }
        $st->execute();
        return $st->fetchAll();
    }

    /** @param array<string,mixed> $filtros */
    public function contar(array $filtros = []): int
    {
        [$where, $params] = $this->where($filtros);
        $st = $this->pdo->prepare('SELECT count(*) FROM movimientos m' . $where);
        foreach ($params as $k => $v) { $st->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR); }
        $st->execute();
        return (int)$st->fetchColumn();
    }
}
