<?php
declare(strict_types=1);
namespace StockControl\Servicio;

use PDO;
use StockControl\Excepciones\StockControlException;

/** Copias de seguridad lógicas (JSON) y restauración transaccional. */
final class RespaldoServicio
{
    private const TABLAS = ['usuarios', 'categorias', 'productos', 'movimientos', 'configuracion'];
    private const SECUENCIAS = ['usuarios' => ['id_usuario', 'usuarios_id_usuario_seq'],
                                'categorias' => ['id_categoria', 'categorias_id_categoria_seq'],
                                'productos'  => ['id_producto', 'productos_id_producto_seq'],
                                'movimientos' => ['id_movimiento', 'movimientos_id_movimiento_seq']];

    public function __construct(private readonly PDO $pdo, private readonly string $directorio) {}

    /** Genera el respaldo y devuelve el nombre del archivo. */
    public function crearRespaldo(): string
    {
        if (!is_dir($this->directorio) && !mkdir($this->directorio, 0775, true) && !is_dir($this->directorio)) {
            throw new StockControlException('No se pudo crear el directorio de respaldos.');
        }
        $this->pdo->beginTransaction();   // lectura consistente
        $this->pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $datos = ['version' => 1, 'generado' => date('c'), 'tablas' => []];
        foreach (self::TABLAS as $t) {
            $datos['tablas'][$t] = $this->pdo->query("SELECT * FROM $t ORDER BY 1")->fetchAll();
        }
        $this->pdo->commit();
        $nombre = 'respaldo_' . date('Ymd_His') . '_' . substr(bin2hex(random_bytes(2)), 0, 4) . '.json';
        $json = json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        if (file_put_contents($this->directorio . '/' . $nombre, $json, LOCK_EX) === false) {
            throw new StockControlException('No se pudo escribir el respaldo.');
        }
        return $nombre;
    }

    /** @return list<array{nombre:string,tamano:int,fecha:string}> */
    public function listar(): array
    {
        $r = [];
        foreach (glob($this->directorio . '/respaldo_*.json') ?: [] as $f) {
            $r[] = ['nombre' => basename($f), 'tamano' => (int)filesize($f), 'fecha' => date('Y-m-d H:i:s', (int)filemtime($f))];
        }
        usort($r, static fn($a, $b) => strcmp($b['nombre'], $a['nombre']));
        return $r;
    }

    public function restaurar(string $nombre): void
    {
        if (!preg_match('/^respaldo_\d{8}_\d{6}_[0-9a-f]{4}\.json$/', $nombre)) {
            throw new StockControlException('Nombre de respaldo no válido.');
        }
        $ruta = $this->directorio . '/' . $nombre;
        if (!is_file($ruta)) { throw new StockControlException('El respaldo no existe.'); }
        $datos = json_decode((string)file_get_contents($ruta), true, 512, JSON_THROW_ON_ERROR);
        foreach (self::TABLAS as $t) {
            if (!isset($datos['tablas'][$t]) || !is_array($datos['tablas'][$t])) {
                throw new StockControlException("El respaldo no contiene la tabla $t.");
            }
        }
        $this->pdo->beginTransaction();
        try {
            $this->pdo->exec('TRUNCATE movimientos, productos, categorias, configuracion, usuarios RESTART IDENTITY CASCADE');
            foreach (self::TABLAS as $t) {
                foreach ($datos['tablas'][$t] as $fila) {
                    $cols = array_keys($fila);
                    foreach ($cols as $c) {
                        if (!preg_match('/^[a-z_]+$/', (string)$c)) { throw new StockControlException('Columna no válida en el respaldo.'); }
                    }
                    $sql = sprintf('INSERT INTO %s (%s) VALUES (%s)', $t, implode(',', $cols), implode(',', array_map(fn($c) => ':' . $c, $cols)));
                    $st = $this->pdo->prepare($sql);
                    foreach ($fila as $c => $v) {
                        $st->bindValue(':' . $c, $v, is_bool($v) ? PDO::PARAM_BOOL : ($v === null ? PDO::PARAM_NULL : PDO::PARAM_STR));
                    }
                    $st->execute();
                }
            }
            foreach (self::SECUENCIAS as $t => [$col, $seq]) {
                $this->pdo->exec("SELECT setval('$seq', COALESCE((SELECT max($col) FROM $t), 0) + 1, false)");
            }
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $e;
        }
    }
}
