<?php use StockControl\Http\{Vista, Sesion}; $e = [Vista::class, 'e']; $v = fn(string $k) => $e($p[$k] ?? '');
$campoError = fn(string $k) => isset($errores[$k]) ? '<small class="error">' . $e($errores[$k]) . '</small>' : ''; ?>
<header class="cabecera"><div><h1><?= $id ? 'Editar producto' : 'Registrar producto' ?></h1><p class="sub"><?= $id ? 'El stock solo se modifica mediante movimientos de entrada o salida.' : 'Complete los datos del nuevo producto.' ?></p></div></header>
<?php if (isset($errores['_'])): ?><div class="aviso aviso-error"><?= $e($errores['_']) ?></div><?php endif; ?>
<form class="tarjeta formulario" method="post" action="<?= $id ? "/productos/$id" : '/productos' ?>" novalidate>
  <input type="hidden" name="_token" value="<?= Sesion::token() ?>">
  <div class="campo"><label for="codigo">Código *</label><input id="codigo" name="codigo" maxlength="30" required value="<?= $v('codigo') ?>"><?= $campoError('codigo') ?></div>
  <div class="campo"><label for="nombre">Nombre *</label><input id="nombre" name="nombre" maxlength="120" required value="<?= $v('nombre') ?>"><?= $campoError('nombre') ?></div>
  <div class="campo ancho"><label for="descripcion">Descripción</label><textarea id="descripcion" name="descripcion" maxlength="300" rows="2"><?= $v('descripcion') ?></textarea><?= $campoError('descripcion') ?></div>
  <div class="campo"><label for="id_categoria">Categoría</label><select id="id_categoria" name="id_categoria"><option value="">Sin categoría</option>
    <?php foreach ($categorias as $c): ?><option value="<?= $c['id_categoria'] ?>" <?= (string)($p['id_categoria'] ?? '') === (string)$c['id_categoria'] ? 'selected' : '' ?>><?= $e($c['nombre']) ?></option><?php endforeach; ?></select><?= $campoError('id_categoria') ?></div>
  <div class="campo"><label for="precio_unitario">Precio unitario</label><input id="precio_unitario" name="precio_unitario" inputmode="decimal" value="<?= $v('precio_unitario') ?>"><?= $campoError('precio_unitario') ?></div>
  <?php if (!$id): ?><div class="campo"><label for="stock">Stock inicial</label><input id="stock" name="stock" type="number" min="0" step="1" value="<?= $v('stock') ?>"><?= $campoError('stock') ?></div>
  <?php else: ?><div class="campo"><label>Stock actual</label><input value="<?= $v('stock') ?>" disabled></div><?php endif; ?>
  <div class="campo"><label for="stock_minimo">Stock mínimo *</label><input id="stock_minimo" name="stock_minimo" type="number" min="0" step="1" required value="<?= $v('stock_minimo') ?>"><?= $campoError('stock_minimo') ?></div>
  <div class="campo ancho acciones"><button class="btn" type="submit">Guardar</button><a class="btn btn-sec" href="/productos">Cancelar</a></div>
</form>
