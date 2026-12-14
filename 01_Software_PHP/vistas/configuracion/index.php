<?php use StockControl\Http\{Vista, Sesion}; $e = [Vista::class, 'e']; $tok = Sesion::token(); ?>
<header class="cabecera"><div><h1>Configuración</h1><p class="sub">Parámetros, categorías y respaldos</p></div></header>
<section class="rejilla2">
 <article class="tarjeta"><h2>Stock mínimo por defecto</h2><form class="formulario una-col" method="post" action="/configuracion/stock-minimo"><input type="hidden" name="_token" value="<?= $tok ?>">
  <div class="campo"><label for="smd">Valor aplicado a productos nuevos</label><input id="smd" name="stock_minimo_defecto" type="number" min="0" value="<?= $minimo ?>"></div><div class="campo acciones"><button class="btn" type="submit">Guardar</button></div></form></article>
 <article class="tarjeta"><h2>Categorías</h2><ul class="lista"><?php foreach ($categorias as $c): ?><li><span><?= $e($c['nombre']) ?></span></li><?php endforeach; ?></ul>
  <form class="formulario una-col" method="post" action="/configuracion/categorias"><input type="hidden" name="_token" value="<?= $tok ?>"><div class="campo"><label for="catn">Nueva categoría</label><input id="catn" name="nombre" maxlength="60" required></div><div class="campo acciones"><button class="btn btn-sec" type="submit">Agregar</button></div></form></article>
</section>
<section class="tarjeta"><h2>Copias de seguridad</h2>
 <form method="post" action="/configuracion/respaldos"><input type="hidden" name="_token" value="<?= $tok ?>"><button class="btn" type="submit">Crear respaldo ahora</button></form>
 <?php if ($respaldos): ?><table class="tabla"><thead><tr><th>Archivo</th><th>Fecha</th><th class="num">Tamaño (KB)</th><th></th></tr></thead><tbody>
 <?php foreach ($respaldos as $r): ?><tr><td><?= $e($r['nombre']) ?></td><td><?= $e($r['fecha']) ?></td><td class="num"><?= number_format($r['tamano'] / 1024, 1, ',', '.') ?></td>
  <td class="fila-acciones"><form method="post" action="/configuracion/restaurar"><input type="hidden" name="_token" value="<?= $tok ?>"><input type="hidden" name="archivo" value="<?= $e($r['nombre']) ?>">
  <button class="enlace-btn" type="submit" data-confirmar="¿Restaurar este respaldo? Se reemplazará TODA la información actual.">Restaurar</button></form></td></tr><?php endforeach; ?></tbody></table>
 <?php else: ?><p class="vacio">Aún no hay respaldos.</p><?php endif; ?></section>
