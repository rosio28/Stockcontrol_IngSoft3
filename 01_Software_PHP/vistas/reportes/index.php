<?php use StockControl\Http\Vista; $e = [Vista::class, 'e']; ?>
<header class="cabecera"><div><h1>Reporte de inventario</h1><p class="sub">Valoración y estado de las existencias activas</p></div>
 <div class="acciones"><a class="btn" href="/reportes/inventario.csv?estado=<?= $e($estado) ?>">Descargar CSV</a></div></header>
<section class="kpis">
  <article class="kpi"><span>Productos</span><strong><?= $ind['total'] ?></strong></article>
  <article class="kpi"><span>Unidades</span><strong><?= number_format($ind['unidades'], 0, ',', '.') ?></strong></article>
  <article class="kpi"><span>Valor total</span><strong><?= number_format((float)$ind['valor'], 2, ',', '.') ?></strong></article>
  <article class="kpi kpi-bajo"><span>Stock bajo</span><strong><?= $ind['bajos'] ?></strong></article>
  <article class="kpi kpi-agotado"><span>Agotados</span><strong><?= $ind['agotados'] ?></strong></article></section>
<form class="filtros" method="get" action="/reportes"><select name="estado" aria-label="Estado"><option value="">Todos los estados</option>
 <?php foreach (['NORMAL', 'BAJO', 'AGOTADO'] as $s): ?><option <?= $estado === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select><button class="btn btn-sec" type="submit">Aplicar</button></form>
<section class="tarjeta"><div class="tabla-caja"><table class="tabla"><thead><tr><?php foreach (['Código','Producto','Categoría','Precio','Stock','Mínimo','Estado','Valor'] as $i => $h): ?><th class="<?= in_array($i, [3,4,5,7]) ? 'num' : '' ?>"><?= $h ?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach ($filas as $f): ?><tr><td><b><?= $e($f[0]) ?></b></td><td><?= $e($f[1]) ?></td><td><?= $e($f[2]) ?></td><td class="num"><?= $e($f[3]) ?></td><td class="num"><?= $f[4] ?></td><td class="num"><?= $f[5] ?></td>
 <td><span class="chip chip-<?= strtolower($f[6]) ?>"><?= $e($f[6]) ?></span></td><td class="num"><?= $e($f[7]) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
