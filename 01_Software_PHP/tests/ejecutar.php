<?php
declare(strict_types=1);
/** Ejecutor mínimo: php tests/ejecutar.php [unitarias|integracion|todas] */
require __DIR__ . '/bootstrap.php';
$suite = $argv[1] ?? 'todas';
$dirs = ['unitarias' => 'Unitarias', 'integracion' => 'Integracion'];
$archivos = [];
foreach ($dirs as $k => $d) { if ($suite === 'todas' || $suite === $k) { foreach (glob(__DIR__ . "/$d/*Test.php") as $f) { $archivos[] = [$d, $f]; } } }
$total = $ok = $fallos = $aserc = 0; $detalle = [];
$t0 = microtime(true);
foreach ($archivos as [$d, $f]) {
    $clase = "StockControl\\Tests\\$d\\" . basename($f, '.php');
    require_once $f;
    $rc = new ReflectionClass($clase);
    foreach ($rc->getMethods(ReflectionMethod::IS_PUBLIC) as $m) {
        if (!str_starts_with($m->getName(), 'test')) { continue; }
        $juegos = [[]];
        foreach ($m->getAttributes() as $at) {
            if (str_ends_with($at->getName(), 'DataProvider')) { $juegos = ($clase . '::' . $at->getArguments()[0])(); }
        }
        foreach ($juegos as $nombreJuego => $args) {
            $total++;
            $etiqueta = $rc->getShortName() . '::' . $m->getName() . ($m->getAttributes() && count($juegos) > 1 ? " [$nombreJuego]" : '');
            $t = new $clase();
            try {
                $t->__ejecutarSetUp();
                try { $m->invokeArgs($t, $args); if ($t->esperada !== null) { throw new AssertionError('Se esperaba ' . $t->esperada); } }
                catch (Throwable $e) {
                    if ($t->esperada !== null && $e instanceof $t->esperada) { $t->aserciones++; }
                    else { throw $e; }
                } finally { $t->__ejecutarTearDown(); }
                $ok++; $aserc += $t->aserciones; echo '.';
            } catch (Throwable $e) {
                $fallos++; $aserc += $t->aserciones; echo 'F';
                $detalle[] = "$etiqueta\n    " . get_class($e) . ': ' . $e->getMessage();
            }
        }
    }
}
printf("\n\nPruebas: %d, correctas: %d, fallidas: %d, aserciones: %d, tiempo: %.2f s\n", $total, $ok, $fallos, $aserc, microtime(true) - $t0);
foreach ($detalle as $d) { echo "\nFALLA: $d\n"; }
exit($fallos > 0 ? 1 : 0);
