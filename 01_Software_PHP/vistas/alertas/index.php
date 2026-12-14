<?php use StockControl\Http\Vista; use StockControl\Dominio\EstadoStock; $e = [Vista::class, 'e']; ?>
<header class="cabecera"><div><h1>Alertas de stock mínimo</h1><p class="sub"><?= count($alertas) ?> producto(s) requieren reposición</p></div></header>
<section class="tarjeta">
<?php if (!$alertas): ?><p class="vacio">Todos los productos activos están por encima de su stock mínimo.</p><?php else: ?>
<table class="tabla"><thead><tr><th>Estado</th><th>Código</th><th>Producto</th><th class="num">Stock</th><th class="num">Mínimo</th><th class="num">Faltante</th><th></th></tr></thead><tbody>
<?php foreach ($alertas as $a): $p = $a['producto']; $estado = $a['estado']; ?>
 <tr><td><?php include __DIR__ . '/../parciales/estado.php'; ?></td><td><b><?= $e($p->codigo) ?></b></td><td><?= $e($p->nombre) ?></td>
  <td class="num"><b><?= $p->stock ?></b></td><td class="num"><?= $p->stockMinimo ?></td><td class="num"><?= $a['faltante'] ?></td>
  <td class="fila-acciones"><a href="/movimientos/nuevo?producto=<?= $p->id ?>&amp;tipo=ENTRADA">Reponer</a></td></tr>
<?php endforeach; ?></tbody></table><?php endif; ?></section>
