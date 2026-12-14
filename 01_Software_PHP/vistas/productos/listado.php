<?php use StockControl\Http\{Vista, Sesion}; $e = [Vista::class, 'e']; $tok = Sesion::token(); ?>
<header class="cabecera"><div><h1>Productos y existencias</h1><p class="sub"><?= $res['total'] ?> producto(s) encontrados</p></div>
  <div class="acciones"><a class="btn" href="/productos/nuevo">Nuevo producto</a><a class="btn btn-sec" href="/reportes/inventario.csv?estado=<?= $e($f['estado']) ?>">Exportar CSV</a></div></header>
<form class="filtros" method="get" action="/productos">
  <input type="search" name="q" value="<?= $e($f['q']) ?>" placeholder="Buscar por código o nombre" aria-label="Buscar">
  <select name="categoria" aria-label="Categoría"><option value="">Todas las categorías</option>
    <?php foreach ($categorias as $c): ?><option value="<?= $c['id_categoria'] ?>" <?= (string)$f['categoria'] === (string)$c['id_categoria'] ? 'selected' : '' ?>><?= $e($c['nombre']) ?></option><?php endforeach; ?></select>
  <select name="estado" aria-label="Estado"><option value="">Todos los estados</option>
    <?php foreach (['NORMAL', 'BAJO', 'AGOTADO'] as $s): ?><option <?= $f['estado'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
  <label class="check"><input type="checkbox" name="inactivos" value="1" <?= !$f['activos'] ? 'checked' : '' ?>> Incluir desactivados</label>
  <button class="btn btn-sec" type="submit">Filtrar</button>
</form>
<section class="tarjeta">
<?php if (!$res['items']): ?><p class="vacio">No se encontraron productos con los filtros indicados.</p><?php else: ?>
<div class="tabla-caja"><table class="tabla" id="tabla-productos"><thead><tr><th>Código</th><th>Producto</th><th>Categoría</th><th class="num">Precio</th><th class="num">Stock</th><th class="num">Mínimo</th><th>Estado</th><th></th></tr></thead><tbody>
<?php foreach ($res['items'] as ['producto' => $p, 'estado' => $estado]): ?>
 <tr class="<?= $p->activo ? '' : 'inactivo' ?>"><td><b><?= $e($p->codigo) ?></b></td><td><?= $e($p->nombre) ?></td><td><?= $e($p->categoria ?? '—') ?></td>
  <td class="num"><?= number_format($p->precioUnitario, 2, ',', '.') ?></td><td class="num"><b><?= $p->stock ?></b></td><td class="num"><?= $p->stockMinimo ?></td>
  <td><?php include __DIR__ . '/../parciales/estado.php'; ?></td>
  <td class="fila-acciones"><a href="/movimientos/nuevo?producto=<?= $p->id ?>">Mover</a><a href="/productos/<?= $p->id ?>/editar">Editar</a>
   <form method="post" action="/productos/<?= $p->id ?>/estado"><input type="hidden" name="_token" value="<?= $tok ?>"><input type="hidden" name="activo" value="<?= $p->activo ? '0' : '1' ?>">
   <button class="enlace-btn" type="submit" <?= $p->activo ? 'data-confirmar="¿Desactivar este producto? Su historial se conservará."' : '' ?>><?= $p->activo ? 'Desactivar' : 'Reactivar' ?></button></form>
   <?php if (\StockControl\Http\Sesion::usuario()?->rol === \StockControl\Dominio\Rol::ADMINISTRADOR): ?><form method="post" action="/productos/<?= $p->id ?>/eliminar"><input type="hidden" name="_token" value="<?= $tok ?>"><button class="enlace-btn" type="submit" data-confirmar="¿Eliminar este producto? Solo es posible si no tiene movimientos aparte del inicial.">Eliminar</button></form><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php include __DIR__ . '/../parciales/paginacion.php'; endif; ?>
</section>
