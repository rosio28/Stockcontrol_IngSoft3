<?php use StockControl\Http\Vista; $e = [Vista::class, 'e']; ?>
<header class="cabecera"><div><h1>Historial de movimientos</h1><p class="sub"><?= $res['total'] ?> movimiento(s)</p></div>
 <div class="acciones"><a class="btn btn-sec" href="/historial/exportar?<?= $e(http_build_query($f)) ?>">Exportar CSV</a></div></header>
<form class="filtros" method="get" action="/historial">
  <select name="producto" aria-label="Producto"><option value="">Todos los productos</option>
   <?php foreach ($productos as ['producto' => $p]): ?><option value="<?= $p->id ?>" <?= $f['id_producto'] === (string)$p->id ? 'selected' : '' ?>><?= $e($p->codigo . ' · ' . $p->nombre) ?></option><?php endforeach; ?></select>
  <select name="tipo" aria-label="Tipo"><option value="">Entradas y salidas</option><option <?= $f['tipo'] === 'ENTRADA' ? 'selected' : '' ?>>ENTRADA</option><option <?= $f['tipo'] === 'SALIDA' ? 'selected' : '' ?>>SALIDA</option></select>
  <input type="date" name="desde" value="<?= $e($f['desde']) ?>" aria-label="Desde"><input type="date" name="hasta" value="<?= $e($f['hasta']) ?>" aria-label="Hasta">
  <button class="btn btn-sec" type="submit">Filtrar</button></form>
<section class="tarjeta">
<?php if (!$res['items']): ?><p class="vacio">No hay movimientos con esos criterios.</p><?php else: ?>
<div class="tabla-caja"><table class="tabla"><thead><tr><th>Fecha</th><th>Producto</th><th>Tipo</th><th class="num">Cantidad</th><th class="num">Anterior</th><th class="num">Resultante</th><th>Motivo</th><th>Usuario</th></tr></thead><tbody>
<?php foreach ($res['items'] as $m): ?><tr><td><?= $e(substr($m['fecha'], 0, 19)) ?></td><td><b><?= $e($m['codigo']) ?></b> <?= $e($m['producto']) ?></td>
 <td><span class="chip chip-<?= strtolower($m['tipo']) ?>"><?= $e($m['tipo']) ?></span></td><td class="num"><?= $m['cantidad'] ?></td><td class="num"><?= $m['stock_anterior'] ?></td><td class="num"><b><?= $m['stock_resultante'] ?></b></td><td><?= $e($m['motivo'] ?? '') ?></td><td><?= $e($m['usuario'] ?? '—') ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php include __DIR__ . '/../parciales/paginacion.php'; endif; ?></section>
