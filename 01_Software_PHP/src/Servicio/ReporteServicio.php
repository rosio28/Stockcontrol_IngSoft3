<?php
declare(strict_types=1);
namespace StockControl\Servicio;

use StockControl\Repositorio\MovimientoRepositorio;
use StockControl\Repositorio\ProductoRepositorio;

/** Indicadores del panel, reporte de inventario y exportación CSV. */
final class ReporteServicio
{
    public function __construct(
        private readonly ProductoRepositorio $productos,
        private readonly MovimientoRepositorio $movimientos,
    ) {}

    /** @return array{total:int,unidades:int,valor:string,agotados:int,bajos:int,normales:int} */
    public function indicadores(): array { return $this->productos->resumen(); }

    /** @param array<string,mixed> $filtros @return list<list<string|int|float>> */
    public function filasInventario(array $filtros = []): array
    {
        $filas = [['Código', 'Producto', 'Categoría', 'Precio unitario', 'Stock', 'Stock mínimo', 'Estado', 'Valor en stock']];
        foreach ($this->productos->listar($filtros, null) as $p) {
            $filas[] = [$p->codigo, $p->nombre, $p->categoria ?? '', number_format($p->precioUnitario, 2, '.', ''),
                        $p->stock, $p->stockMinimo, ProductoServicio::estadoDe($p)->value,
                        number_format($p->precioUnitario * $p->stock, 2, '.', '')];
        }
        return $filas;
    }

    /** @param array<string,mixed> $filtros @return list<list<string|int|float>> */
    public function filasMovimientos(array $filtros = []): array
    {
        $filas = [['Fecha', 'Código', 'Producto', 'Tipo', 'Cantidad', 'Stock anterior', 'Stock resultante', 'Motivo', 'Usuario']];
        foreach ($this->movimientos->listar($filtros, null) as $m) {
            $filas[] = [$m['fecha'], $m['codigo'], $m['producto'], $m['tipo'], $m['cantidad'],
                        $m['stock_anterior'], $m['stock_resultante'], $m['motivo'] ?? '', $m['usuario'] ?? ''];
        }
        return $filas;
    }

    /** @param list<list<string|int|float>> $filas */
    public static function aCsv(array $filas): string
    {
        $h = fopen('php://temp', 'r+');
        fwrite($h, "\xEF\xBB\xBF");
        foreach ($filas as $fila) {
            fputcsv($h, array_map([self::class, 'neutralizar'], $fila), ',', '"', '\\');
        }
        rewind($h);
        $csv = (string)stream_get_contents($h);
        fclose($h);
        return $csv;
    }

    /** Evita inyección de fórmulas al abrir el CSV en hojas de cálculo. */
    private static function neutralizar(string|int|float $v): string|int|float
    {
        return is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'" . $v : $v;
    }
}
