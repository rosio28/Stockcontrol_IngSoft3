<?php use StockControl\Http\{Vista, Sesion}; $e = [Vista::class, 'e'];
$err = fn(string $k) => isset($errores[$k]) ? '<small class="error">' . $e($errores[$k]) . '</small>' : ''; ?>
<header class="cabecera"><div><h1>Mi cuenta</h1><p class="sub">Datos de la sesión y cambio de contraseña</p></div></header>
<?php if (isset($errores['_'])): ?><div class="aviso aviso-error"><?= $e($errores['_']) ?></div><?php endif; ?>
<section class="rejilla2">
 <article class="tarjeta"><h2>Datos</h2><ul class="lista">
  <li><span>Usuario</span><b><?= $e($u->nombreUsuario) ?></b></li><li><span>Nombre</span><b><?= $e($u->nombreCompleto) ?></b></li><li><span>Rol</span><b><?= $e($u->rol->etiqueta()) ?></b></li></ul></article>
 <article class="tarjeta"><h2>Cambiar contraseña</h2>
  <form class="formulario una-col" method="post" action="/cuenta/clave"><input type="hidden" name="_token" value="<?= Sesion::token() ?>">
   <div class="campo"><label for="actual">Contraseña actual</label><input id="actual" name="actual" type="password" required><?= $err('actual') ?></div>
   <div class="campo"><label for="nueva">Nueva contraseña (mínimo 6 caracteres)</label><input id="nueva" name="nueva" type="password" required><?= $err('nueva') ?></div>
   <div class="campo"><label for="nueva2">Confirmar nueva contraseña</label><input id="nueva2" name="nueva2" type="password" required><?= $err('nueva2') ?></div>
   <div class="campo acciones"><button class="btn" type="submit">Guardar contraseña</button></div></form></article>
</section>
