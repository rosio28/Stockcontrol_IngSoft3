<?php use StockControl\Http\{Vista, Sesion}; $e = [Vista::class, 'e']; $tok = Sesion::token(); $edit = $c !== null; ?>
<header class="cabecera"><div><h1><?= $edit ? 'Editar categoría' : 'Nueva categoría' ?></h1></div></header>
<section class="tarjeta"><?php if (!empty($errores['_'])): ?><div class="aviso aviso-error"><?= $e($errores['_']) ?></div><?php endif; ?>
<form class="formulario" method="post" action="<?= $edit ? '/categorias/' . (int)$c['id_categoria'] : '/categorias' ?>"><input type="hidden" name="_token" value="<?= $tok ?>">
 <div class="campo"><label for="nombre">Nombre</label><input id="nombre" name="nombre" maxlength="60" required value="<?= $e((string)($d['nombre'] ?? '')) ?>"><?php if (!empty($errores['nombre'])): ?><small class="error"><?= $e($errores['nombre']) ?></small><?php endif; ?></div>
 <div class="campo"><label for="descripcion">Descripción (opcional)</label><input id="descripcion" name="descripcion" maxlength="200" value="<?= $e((string)($d['descripcion'] ?? '')) ?>"><?php if (!empty($errores['descripcion'])): ?><small class="error"><?= $e($errores['descripcion']) ?></small><?php endif; ?></div>
 <div class="campo acciones"><button class="btn" type="submit">Guardar</button><a class="btn btn-sec" href="/categorias">Cancelar</a></div></form></section>
