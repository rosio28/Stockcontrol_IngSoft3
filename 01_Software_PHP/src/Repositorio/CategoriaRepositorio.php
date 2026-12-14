<?php
declare(strict_types=1);
namespace StockControl\Repositorio;

use PDO;

final class CategoriaRepositorio
{
    public function __construct(private readonly PDO $pdo) {}

    /** @return list<array{id_categoria:int,nombre:string}> */
    public function listar(): array
    {
        return $this->pdo->query('SELECT id_categoria, nombre FROM categorias ORDER BY nombre')->fetchAll();
    }

    public function existe(int $id): bool
    {
        $st = $this->pdo->prepare('SELECT 1 FROM categorias WHERE id_categoria = :id');
        $st->execute([':id' => $id]);
        return (bool)$st->fetchColumn();
    }

    public function insertar(string $nombre, ?string $descripcion = null): int
    {
        $st = $this->pdo->prepare('INSERT INTO categorias (nombre, descripcion) VALUES (:n, :d) RETURNING id_categoria');
        $st->execute([':n' => $nombre, ':d' => $descripcion]);
        return (int)$st->fetchColumn();
    }

    /** @return list<array{id_categoria:int,nombre:string,descripcion:?string,productos:int}> */
    public function listarConConteo(): array
    {
        return $this->pdo->query('SELECT c.id_categoria, c.nombre, c.descripcion, count(p.id_producto)::int AS productos
            FROM categorias c LEFT JOIN productos p ON p.id_categoria = c.id_categoria
            GROUP BY c.id_categoria ORDER BY c.nombre')->fetchAll();
    }

    /** @return array{id_categoria:int,nombre:string,descripcion:?string}|null */
    public function obtener(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT id_categoria, nombre, descripcion FROM categorias WHERE id_categoria = :id');
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function actualizar(int $id, string $nombre, ?string $descripcion): void
    {
        $st = $this->pdo->prepare('UPDATE categorias SET nombre = :n, descripcion = :d WHERE id_categoria = :id');
        $st->execute([':n' => $nombre, ':d' => $descripcion, ':id' => $id]);
    }

    public function contarProductos(int $id): int
    {
        $st = $this->pdo->prepare('SELECT count(*) FROM productos WHERE id_categoria = :id');
        $st->execute([':id' => $id]);
        return (int)$st->fetchColumn();
    }

    public function eliminar(int $id): void
    {
        $st = $this->pdo->prepare('DELETE FROM categorias WHERE id_categoria = :id');
        $st->execute([':id' => $id]);
    }
}
