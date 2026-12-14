<?php
declare(strict_types=1);
namespace StockControl\Repositorio;

use PDO;
use StockControl\Dominio\Usuario;

final class UsuarioRepositorio
{
    public function __construct(private readonly PDO $pdo) {}

    public function buscarPorNombre(string $nombre): ?Usuario
    {
        $st = $this->pdo->prepare('SELECT * FROM usuarios WHERE lower(nombre_usuario) = lower(:n)');
        $st->execute([':n' => $nombre]);
        $f = $st->fetch();
        return $f ? Usuario::desdeFila($f) : null;
    }

    public function buscarPorId(int $id): ?Usuario
    {
        $st = $this->pdo->prepare('SELECT * FROM usuarios WHERE id_usuario = :i');
        $st->execute([':i' => $id]);
        $f = $st->fetch();
        return $f ? Usuario::desdeFila($f) : null;
    }

    /** @return list<Usuario> */
    public function listar(): array
    {
        return array_map([Usuario::class, 'desdeFila'], $this->pdo->query('SELECT * FROM usuarios ORDER BY lower(nombre_usuario)')->fetchAll());
    }

    public function insertar(string $nombre, string $completo, string $rol, string $hash): int
    {
        $st = $this->pdo->prepare('INSERT INTO usuarios (nombre_usuario, nombre_completo, rol, clave_hash) VALUES (:n, :c, :r, :h) RETURNING id_usuario');
        $st->execute([':n' => $nombre, ':c' => $completo, ':r' => $rol, ':h' => $hash]);
        return (int)$st->fetchColumn();
    }

    public function actualizar(int $id, string $completo, string $rol, bool $activo): void
    {
        $st = $this->pdo->prepare('UPDATE usuarios SET nombre_completo = :c, rol = :r, activo = :a WHERE id_usuario = :i');
        $st->bindValue(':c', $completo); $st->bindValue(':r', $rol); $st->bindValue(':a', $activo, PDO::PARAM_BOOL); $st->bindValue(':i', $id, PDO::PARAM_INT);
        $st->execute();
    }

    public function cambiarClave(int $id, string $hash): void
    {
        $st = $this->pdo->prepare('UPDATE usuarios SET clave_hash = :h WHERE id_usuario = :i');
        $st->execute([':h' => $hash, ':i' => $id]);
    }

    public function contarMovimientos(int $id): int
    {
        $st = $this->pdo->prepare('SELECT count(*) FROM movimientos WHERE id_usuario = :i');
        $st->execute([':i' => $id]);
        return (int)$st->fetchColumn();
    }

    public function eliminar(int $id): void
    {
        $this->pdo->prepare('DELETE FROM usuarios WHERE id_usuario = :i')->execute([':i' => $id]);
    }

    public function contarAdministradoresActivos(): int
    {
        return (int)$this->pdo->query("SELECT count(*) FROM usuarios WHERE rol = 'ADMINISTRADOR' AND activo")->fetchColumn();
    }
}
