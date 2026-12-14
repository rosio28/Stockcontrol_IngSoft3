<?php
declare(strict_types=1);
namespace StockControl\Servicio;

use PDOException;
use StockControl\Excepciones\StockControlException;
use StockControl\Excepciones\ValidacionException;
use StockControl\Repositorio\CategoriaRepositorio;

/** CRUD de categorías de producto (solo administrador). */
final class CategoriaServicio
{
    public function __construct(private readonly CategoriaRepositorio $categorias) {}

    /** @return list<array{id_categoria:int,nombre:string,descripcion:?string,productos:int}> */
    public function listar(): array { return $this->categorias->listarConConteo(); }

    /** @return array{id_categoria:int,nombre:string,descripcion:?string}|null */
    public function obtener(int $id): ?array { return $this->categorias->obtener($id); }

    /** @param array<string,mixed> $d */
    public function crear(array $d): int
    {
        [$n, $desc] = $this->validar($d);
        try { return $this->categorias->insertar($n, $desc); }
        catch (PDOException $e) { throw $this->duplicado($e); }
    }

    /** @param array<string,mixed> $d */
    public function editar(int $id, array $d): void
    {
        $this->categorias->obtener($id) ?? throw new StockControlException('La categoría no existe.');
        [$n, $desc] = $this->validar($d);
        try { $this->categorias->actualizar($id, $n, $desc); }
        catch (PDOException $e) { throw $this->duplicado($e); }
    }

    public function eliminar(int $id): void
    {
        $this->categorias->obtener($id) ?? throw new StockControlException('La categoría no existe.');
        $n = $this->categorias->contarProductos($id);
        if ($n > 0) {
            throw new StockControlException("No se puede eliminar: la categoría tiene $n producto(s). Reasígnelos primero.");
        }
        $this->categorias->eliminar($id);
    }

    /** @param array<string,mixed> $d @return array{0:string,1:?string} */
    private function validar(array $d): array
    {
        $n = trim((string)($d['nombre'] ?? ''));
        $desc = trim((string)($d['descripcion'] ?? ''));
        $e = [];
        if ($n === '' || mb_strlen($n) > 60) { $e['nombre'] = 'El nombre de la categoría es obligatorio (máx. 60).'; }
        if (mb_strlen($desc) > 200) { $e['descripcion'] = 'La descripción admite máximo 200 caracteres.'; }
        if ($e) { throw new ValidacionException($e); }
        return [$n, $desc === '' ? null : $desc];
    }

    private function duplicado(PDOException $e): \Throwable
    {
        return $e->getCode() === '23505' ? new ValidacionException(['nombre' => 'La categoría ya existe.']) : $e;
    }
}
