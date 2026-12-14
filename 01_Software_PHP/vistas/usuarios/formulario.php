<?php use StockControl\Http\{Vista, Sesion}; $e = [Vista::class, 'e']; $v = fn(string $k) => $e($d[$k] ?? '');
$err = fn(string $k) => isset($errores[$k]) ? '<small class="error">' . $e($errores[$k]) . '</small>' : '';
$nuevo = $u === null; ?>
<header class="cabecera"><div><h1><?= $nuevo ? 'Nuevo usuario' : 'Editar usuario' ?></h1><p class="sub"><?= $nuevo ? 'Cree una cuenta y asigne su rol.' : 'Modifique el rol, el estado o restablezca la contraseña.' ?></p></div></header>
<?php if (isset($errores['_'])): ?><div class="aviso aviso-error"><?= $e($errores['_']) ?></div><?php endif; ?>
<form class="tarjeta formulario" method="post" action="<?= $nuevo ? '/usuarios' : '/usuarios/' . $u->id ?>" novalidate autocomplete="off">
 <input type="hidden" name="_token" value="<?= Sesion::token() ?>">
 <div class="campo"><label for="nombre_usuario">Usuario *</label><?php if ($nuevo): ?><input id="nombre_usuario" name="nombre_usuario" maxlength="30" required value="<?= $v('nombre_usuario') ?>"><?= $err('nombre_usuario') ?><?php else: ?><input id="nombre_usuario" value="<?= $v('nombre_usuario') ?>" disabled><?php endif; ?></div>
 <div class="campo"><label for="nombre_completo">Nombre completo *</label><input id="nombre_completo" name="nombre_completo" maxlength="80" required value="<?= $v('nombre_completo') ?>"><?= $err('nombre_completo') ?></div>
 <div class="campo"><label for="rol">Rol *</label><select id="rol" name="rol">
  <?php foreach (\StockControl\Dominio\Rol::cases() as $r): ?><option value="<?= $r->value ?>" <?= ($d['rol'] ?? '') === $r->value ? 'selected' : '' ?>><?= $e($r->etiqueta()) ?></option><?php endforeach; ?></select><?= $err('rol') ?></div>
 <?php if (!$nuevo): ?><div class="campo"><label for="activo">Estado</label><label class="check"><input type="checkbox" id="activo" name="activo" value="1" <?= !empty($d['activo']) ? 'checked' : '' ?>> Cuenta activa</label></div><?php endif; ?>
 <div class="campo"><label for="clave"><?= $nuevo ? 'Contraseña *' : 'Nueva contraseña (opcional)' ?></label><input id="clave" name="clave" type="password" <?= $nuevo ? 'required' : '' ?>><?= $err('clave') ?></div>
 <div class="campo"><label for="clave2">Confirmar contraseña</label><input id="clave2" name="clave2" type="password"><?= $err('clave2') ?></div>
 <div class="campo acciones ancho"><button class="btn" type="submit"><?= $nuevo ? 'Crear usuario' : 'Guardar cambios' ?></button> <a class="btn btn-sec" href="/usuarios">Cancelar</a></div>
</form>
