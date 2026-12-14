<?php
declare(strict_types=1);
/**
 * Medición de tiempos de respuesta (REQ-NF02, umbral < 3 s) con distintos volúmenes.
 * Uso: SC_PERF_DB_PORT=5433 php tools/medir_rendimiento.php [salida.json]
 * Crea/usa la BD `stockcontrol_perf` (se recarga el esquema). Mide a nivel de servicio (PDO + PostgreSQL real).
 */
require __DIR__ . '/../src/bootstrap.php';
use StockControl\Config\Database;
use StockControl\Http\Contenedor;

$cfg = ['db' => ['host' => getenv('SC_PERF_DB_HOST') ?: '127.0.0.1', 'port' => getenv('SC_PERF_DB_PORT') ?: '5433',
        'name' => getenv('SC_PERF_DB_NAME') ?: 'stockcontrol_perf', 'user' => getenv('SC_PERF_DB_USER') ?: 'stockcontrol', 'password' => getenv('SC_PERF_DB_PASS') ?: 'stockcontrol'],
        'app' => ['dir_respaldos' => sys_get_temp_dir() . '/sc_perf_resp']];
$pdo = Database::conectar($cfg['db']);
$volumenes = array_map('intval', array_slice($argv, 2)) ?: [100, 1000, 10000, 50000];
$REP = 30; $salida = [];

function estadisticas(array $ms): array {
    sort($ms); $n = count($ms);
    return ['n' => $n, 'min_ms' => round($ms[0], 2), 'media_ms' => round(array_sum($ms) / $n, 2),
            'p95_ms' => round($ms[(int)ceil(0.95 * $n) - 1], 2), 'max_ms' => round($ms[$n - 1], 2)];
}
function medir(callable $f, int $rep): array {
    $f();   // calentamiento (no se registra)
    $t = [];
    for ($i = 0; $i < $rep; $i++) { $a = hrtime(true); $f(); $t[] = (hrtime(true) - $a) / 1e6; }
    return estadisticas($t);
}

foreach ($volumenes as $N) {
    $pdo->exec(file_get_contents(__DIR__ . '/../../03_Base_de_Datos_PostgreSQL/01_schema.sql'));
    $pdo->exec("INSERT INTO categorias (nombre) SELECT 'Cat ' || g FROM generate_series(1,10) g");
    // Carga masiva: ~10% agotados, ~20% bajos, resto normales; 3 movimientos por producto
    $pdo->exec("INSERT INTO productos (codigo, nombre, id_categoria, precio_unitario, stock, stock_minimo)
                SELECT 'P' || lpad(g::text, 6, '0'), 'Producto de prueba ' || g, 1 + (g % 10), (g % 100) + 0.5,
                       CASE WHEN g % 10 = 0 THEN 0 WHEN g % 5 = 1 THEN 3 ELSE 50 + (g % 200) END, 5
                FROM generate_series(1, $N) g");
    $pdo->exec("INSERT INTO movimientos (id_producto, tipo, cantidad, stock_anterior, stock_resultante, motivo)
                SELECT p.id_producto, 'ENTRADA', p.stock, 0, p.stock, 'carga' FROM productos p WHERE p.stock > 0");
    $pdo->exec("INSERT INTO movimientos (id_producto, tipo, cantidad, stock_anterior, stock_resultante)
                SELECT p.id_producto, 'ENTRADA', 1, p.stock, p.stock + 1 FROM productos p, generate_series(1,2) WHERE false");
    $pdo->exec('ANALYZE');
    $c = new Contenedor($cfg, $pdo);
    $nMov = (int)$pdo->query('SELECT count(*) FROM movimientos')->fetchColumn();
    $id = (int)$pdo->query("SELECT id_producto FROM productos WHERE stock >= 50 ORDER BY id_producto LIMIT 1")->fetchColumn();
    $k = 0;
    $r = ['productos' => $N, 'movimientos' => $nMov, 'repeticiones' => $REP, 'operaciones' => []];
    $r['operaciones']['Consultar existencias (pág. 1, sin filtro)'] = medir(fn() => $c->productos->consultarExistencias([], 1, 25), $REP);
    $r['operaciones']['Buscar por nombre (texto parcial)']          = medir(fn() => $c->productos->consultarExistencias(['q' => 'prueba 1234'], 1, 25), $REP);
    $r['operaciones']['Filtrar por estado BAJO']                    = medir(fn() => $c->productos->consultarExistencias(['estado' => 'BAJO'], 1, 25), $REP);
    $r['operaciones']['Generar alertas de stock mínimo']            = medir(fn() => $c->alertas->generarAlertas(), $REP);
    $r['operaciones']['Indicadores del panel']                      = medir(fn() => $c->reportes->indicadores(), $REP);
    $r['operaciones']['Historial de movimientos (pág. 1)']          = medir(fn() => $c->movimientos->historial([], 1, 25), $REP);
    $r['operaciones']['Registrar movimiento (entrada)']             = medir(fn() => $c->movimientos->registrarMovimiento(['id_producto' => (string)$id, 'tipo' => 'ENTRADA', 'cantidad' => '1']), $REP);
    $r['operaciones']['Registrar movimiento (salida)']              = medir(fn() => $c->movimientos->registrarMovimiento(['id_producto' => (string)$id, 'tipo' => 'SALIDA', 'cantidad' => '1']), $REP);
    $r['operaciones']['Registrar producto']                         = medir(function () use ($c, &$k) { $k++; $c->productos->registrarProducto(['codigo' => 'NEW' . $k . uniqid(), 'nombre' => 'Nuevo', 'stock' => '5', 'stock_minimo' => '2']); }, $REP);
    $r['operaciones']['Exportar inventario a CSV (todo el inventario)'] = medir(fn() => \StockControl\Servicio\ReporteServicio::aCsv($c->reportes->filasInventario(['activos' => true])), 5);
    $r['max_ms_global'] = max(array_map(fn($o) => $o['max_ms'], $r['operaciones']));
    $r['cumple_menor_3s'] = $r['max_ms_global'] < 3000;
    $salida[] = $r;
    fprintf(STDERR, "N=%d listo (max global %.1f ms)\n", $N, $r['max_ms_global']);
}
$json = json_encode(['fecha' => date('c'), 'php' => PHP_VERSION, 'postgresql' => $pdo->query('SHOW server_version')->fetchColumn(), 'resultados' => $salida], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
file_put_contents($argv[1] ?? 'php://stdout', $json);
