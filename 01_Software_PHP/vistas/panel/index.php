<?php use StockControl\Http\Vista; $e = [Vista::class, 'e']; ?>
<header class="cabecera"><div><h1>Panel de inventario</h1><p class="sub">Resumen del estado actual de las existencias</p></div>
  <div class="acciones"><a class="btn" href="/movimientos/nuevo">Registrar movimiento</a><a class="btn btn-sec" href="/productos/nuevo">Nuevo producto</a></div></header>
<section class="kpis">
  <article class="kpi"><span>Productos activos</span><strong><?= $ind['total'] ?></strong></article>
  <article class="kpi"><span>Unidades en stock</span><strong><?= number_format($ind['unidades'], 0, ',', '.') ?></strong></article>
  <article class="kpi"><span>Valor del inventario</span><strong><?= number_format((float)$ind['valor'], 2, ',', '.') ?></strong></article>
  <article class="kpi kpi-bajo"><span>Stock bajo</span><strong><?= $ind['bajos'] ?></strong></article>
  <article class="kpi kpi-agotado"><span>Agotados</span><strong><?= $ind['agotados'] ?></strong></article>
</section>
<section class="rejilla2">
  <article class="tarjeta"><h2>Distribución por estado</h2>
    <?php $t = max(1, $ind['total']); foreach ([['Normal','normal',$ind['normales']],['Bajo','bajo',$ind['bajos']],['Agotado','agotado',$ind['agotados']]] as [$n,$c,$v]): ?>
      <div class="barra-fila"><span><?= $n ?></span><div class="barra"><i class="b-<?= $c ?>" style="width:<?= round($v / $t * 100) ?>%"></i></div><b><?= $v ?></b></div>
    <?php endforeach; ?>
  </article>
  <article class="tarjeta"><h2>Alertas prioritarias</h2>
    <?php if (!$alertas): ?><p class="vacio">No hay productos por debajo del stock mínimo.</p><?php else: ?>
    <ul class="lista"><?php foreach ($alertas as $a): ?>
      <li><span><b><?= $e($a['producto']->codigo) ?></b> <?= $e($a['producto']->nombre) ?></span>
          <span><?php $estado = $a['estado']; include __DIR__ . '/../parciales/estado.php'; ?> <small><?= $a['producto']->stock ?>/<?= $a['producto']->stockMinimo ?></small></span></li>
    <?php endforeach; ?></ul><a class="enlace" href="/alertas">Ver todas las alertas →</a><?php endif; ?>
  </article>
</section>
<section class="tarjeta"><h2>Últimos movimientos</h2>
  <?php if (!$ultimos): ?><p class="vacio">Aún no hay movimientos.</p><?php else: ?>
  <table class="tabla"><thead><tr><th>Fecha</th><th>Producto</th><th>Tipo</th><th class="num">Cantidad</th><th class="num">Stock resultante</th></tr></thead><tbody>
  <?php foreach ($ultimos as $m): ?><tr><td><?= $e(substr($m['fecha'], 0, 16)) ?></td><td><?= $e($m['codigo'] . ' · ' . $m['producto']) ?></td>
    <td><span class="chip chip-<?= strtolower($m['tipo']) ?>"><?= $e($m['tipo']) ?></span></td><td class="num"><?= $m['cantidad'] ?></td><td class="num"><?= $m['stock_resultante'] ?></td></tr><?php endforeach; ?>
  </tbody></table><?php endif; ?>
</section>
