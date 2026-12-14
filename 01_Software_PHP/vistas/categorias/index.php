<?php use StockControl\Http\{Vista, Sesion}; $e = [Vista::class, 'e']; $tok = Sesion::token(); ?>
<header class="cabecera"><div><h1>Categorías</h1><p class="sub"><?= count($categorias) ?> categoría(s) · administración completa (crear, consultar, editar y eliminar)</p></div>
 <div class="acciones"><a class="btn" href="/categorias/nuevo">Nueva categoría</a></div></header>
<section class="tarjeta"><div class="tabla-caja"><table class="tabla"><thead><tr><th>Nombre</th><th>Descripción</th><th>Productos</th><th></th></tr></thead><tbody>
<?php foreach ($categorias as $c): ?><tr><td><b><?= $e($c['nombre']) ?></b></td><td><?= $e((string)($c['descripcion'] ?? '')) ?></td><td><?= (int)$c['productos'] ?></td>
 <td class="fila-acciones"><a href="/categorias/<?= (int)$c['id_categoria'] ?>/editar">Editar</a>
  <form method="post" action="/categorias/<?= (int)$c['id_categoria'] ?>/eliminar" style="display:inline"><input type="hidden" name="_token" value="<?= $tok ?>">
   <button class="enlace-btn" type="submit" data-confirmar="¿Eliminar la categoría «<?= $e($c['nombre']) ?>»? Solo es posible si no tiene productos.">Eliminar</button></form></td></tr><?php endforeach; ?>
<?php if (!$categorias): ?><tr><td colspan="4">No hay categorías registradas.</td></tr><?php endif; ?></tbody></table></div></section>
