<?php use StockControl\Http\{Vista, Sesion}; $e = [Vista::class, 'e']; ?>
<section class="login">
 <div class="marca"><span class="logo">SC</span><div><strong>StockControl</strong><small>Control de inventario</small></div></div>
 <h1>Iniciar sesión</h1>
 <?php if ($error): ?><div class="aviso aviso-error" role="alert"><?= $e($error) ?></div><?php endif; ?>
 <form class="formulario una-col" method="post" action="/login" autocomplete="off">
  <input type="hidden" name="_token" value="<?= Sesion::token() ?>">
  <div class="campo"><label for="nombre_usuario">Usuario</label><input id="nombre_usuario" name="nombre_usuario" maxlength="30" required autofocus value="<?= $e($nombre) ?>"></div>
  <div class="campo"><label for="clave">Contraseña</label><input id="clave" name="clave" type="password" maxlength="72" required></div>
  <div class="campo acciones"><button class="btn" type="submit">Ingresar</button></div>
 </form>
 <aside class="demo"><strong>USUARIOS</strong>
  <table class="tabla"><thead><tr><th>Usuario</th><th>Contraseña</th><th>Rol</th></tr></thead><tbody>
   <tr><td>admin</td><td>admin123</td><td>Administrador</td></tr>
   <tr><td>encargado</td><td>encargado123</td><td>Encargado de almacén</td></tr></tbody></table>
</section>
