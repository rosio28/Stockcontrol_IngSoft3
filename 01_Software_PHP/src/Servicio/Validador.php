<?php
declare(strict_types=1);
namespace StockControl\Servicio;

use StockControl\Excepciones\ValidacionException;

/** Validación y normalización de datos de entrada (robustez, REQ-NF01/RNF-ROB). */
final class Validador
{
    public const CANTIDAD_MAXIMA_MOVIMIENTO = 1_000_000;

    /**
     * @param array<string,mixed> $in
     * @return array{codigo:string,nombre:string,descripcion:?string,id_categoria:?int,precio_unitario:string,stock:int,stock_minimo:int}
     * @throws ValidacionException
     */
    public static function validarProducto(array $in, bool $esRegistro = true): array
    {
        $err = [];
        $codigo = strtoupper(trim((string)($in['codigo'] ?? '')));
        if ($codigo === '' || strlen($codigo) > 30 || !preg_match('/^[A-Z0-9._-]+$/', $codigo)) {
            $err['codigo'] = 'El código es obligatorio (máx. 30; letras, números, punto, guion).';
        }
        $nombre = trim((string)($in['nombre'] ?? ''));
        if ($nombre === '' || mb_strlen($nombre) > 120) {
            $err['nombre'] = 'El nombre es obligatorio (máx. 120 caracteres).';
        }
        $desc = trim((string)($in['descripcion'] ?? ''));
        if (mb_strlen($desc) > 300) { $err['descripcion'] = 'La descripción admite máx. 300 caracteres.'; }

        $idCat = null;
        $rawCat = trim((string)($in['id_categoria'] ?? ''));
        if ($rawCat !== '') {
            if (!ctype_digit($rawCat)) { $err['id_categoria'] = 'Categoría no válida.'; }
            else { $idCat = (int)$rawCat; }
        }
        $precioRaw = str_replace(',', '.', trim((string)($in['precio_unitario'] ?? '')));
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $precioRaw) || (float)$precioRaw <= 0) {
            $err['precio_unitario'] = 'Precio no válido (obligatorio, mayor que 0 y hasta 2 decimales).';
        }
        $stock = 0;
        if ($esRegistro) {
            $s = trim((string)($in['stock'] ?? '0'));
            if ($s === '') { $s = '0'; }
            if (!ctype_digit($s) || (int)$s > CalculadoraStock::STOCK_MAXIMO) {
                $err['stock'] = 'El stock inicial debe ser un entero entre 0 y ' . CalculadoraStock::STOCK_MAXIMO . '.';
            } else { $stock = (int)$s; }
        }
        $m = trim((string)($in['stock_minimo'] ?? ''));
        $minimo = 0;
        if ($m === '' || !ctype_digit($m) || (int)$m > CalculadoraStock::STOCK_MAXIMO) {
            $err['stock_minimo'] = 'El stock mínimo debe ser un entero ≥ 0.';
        } else { $minimo = (int)$m; }

        if ($err) { throw new ValidacionException($err); }
        return [
            'codigo' => $codigo, 'nombre' => $nombre, 'descripcion' => $desc === '' ? null : $desc,
            'id_categoria' => $idCat, 'precio_unitario' => $precioRaw, 'stock' => $stock, 'stock_minimo' => $minimo,
        ];
    }

    /**
     * @param array<string,mixed> $in
     * @return array{id_producto:int,tipo:string,cantidad:int,motivo:?string}
     * @throws ValidacionException
     */
    public static function validarMovimiento(array $in): array
    {
        $err = [];
        $id = trim((string)($in['id_producto'] ?? ''));
        if ($id === '' || !ctype_digit($id) || (int)$id < 1) { $err['id_producto'] = 'Seleccione un producto.'; }
        $tipo = strtoupper(trim((string)($in['tipo'] ?? '')));
        if ($tipo !== CalculadoraStock::TIPO_ENTRADA && $tipo !== CalculadoraStock::TIPO_SALIDA) {
            $err['tipo'] = 'El tipo debe ser ENTRADA o SALIDA.';
        }
        $c = trim((string)($in['cantidad'] ?? ''));
        $cantidad = 0;
        if ($c === '' || !ctype_digit($c) || (int)$c < 1 || (int)$c > self::CANTIDAD_MAXIMA_MOVIMIENTO) {
            $err['cantidad'] = 'La cantidad debe ser un entero entre 1 y ' . self::CANTIDAD_MAXIMA_MOVIMIENTO . '.';
        } else { $cantidad = (int)$c; }
        $motivo = trim((string)($in['motivo'] ?? ''));
        if (mb_strlen($motivo) > 200) { $err['motivo'] = 'El motivo admite máx. 200 caracteres.'; }
        if ($err) { throw new ValidacionException($err); }
        return ['id_producto' => (int)$id, 'tipo' => $tipo, 'cantidad' => $cantidad, 'motivo' => $motivo === '' ? null : $motivo];
    }
}
