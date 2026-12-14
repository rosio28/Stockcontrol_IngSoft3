<?php use StockControl\Http\{Vista, Sesion}; $e = [Vista::class, 'e']; $tok = Sesion::token(); ?>
<header class="cabecera"><div><h1>Usuarios</h1><p class="sub"><?= count($usuarios) ?> usuario(s) · roles: Administrador y Encargado de almacén</p></div>
 <div class="acciones"><a class="btn" href="/usuarios/nuevo">Nuevo usuario</a></div></header>
<section class="tarjeta"><div class="tabla-caja"><table class="tabla"><thead><tr><th>Usuario</th><th>Nombre completo</th><th>Rol</th><th>Estado</th><th></th></tr></thead><tbody>
<?php foreach ($usuarios as $u): ?><tr><td><b><?= $e($u->nombreUsuario) ?></b><?= $u->id === $actual ? ' <small>(usted)</small>' : '' ?></td><td><?= $e($u->nombreCompleto) ?></td><td><?= $e($u->rol->etiqueta()) ?></td>
 <td><span class="chip <?= $u->activo ? 'chip-entrada' : 'chip-salida' ?>"><?= $u->activo ? 'Activo' : 'Inactivo' ?></span></td>
 <td class="fila-acciones"><a href="/usuarios/<?= $u->id ?>/editar">Editar</a>
  <form method="post" action="/usuarios/<?= $u->id ?>/estado" style="display:inline"><input type="hidden" name="_token" value="<?= $tok ?>"><input type="hidden" name="activo" value="<?= $u->activo ? '0' : '1' ?>">
   <button class="enlace-btn" type="submit"><?= $u->activo ? 'Desactivar' : 'Activar' ?></button></form>
  <form method="post" action="/usuarios/<?= $u->id ?>/eliminar" style="display:inline"><input type="hidden" name="_token" value="<?= $tok ?>"><button class="enlace-btn" type="submit" data-confirmar="¿Eliminar este usuario? Solo es posible si no registró movimientos.">Eliminar</button></form></td></tr><?php endforeach; ?></tbody></table></div></section>
