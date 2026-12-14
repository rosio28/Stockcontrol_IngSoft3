<?php use StockControl\Http\{Vista, Sesion}; $e = [Vista::class, 'e'];
$nav = ['panel' => ['/', 'Panel'], 'productos' => ['/productos', 'Productos'], 'movimientos' => ['/movimientos/nuevo', 'Movimientos'],
        'alertas' => ['/alertas', 'Alertas'], 'historial' => ['/historial', 'Historial'], 'reportes' => ['/reportes', 'Reportes']];
$usr = Sesion::usuario();
if ($usr !== null && $usr->rol === \StockControl\Dominio\Rol::ADMINISTRADOR) { $nav += ['categorias' => ['/categorias', 'Categorías'], 'usuarios' => ['/usuarios', 'Usuarios'], 'configuracion' => ['/configuracion', 'Configuración']]; }
if ($usr !== null) { $nav += ['cuenta' => ['/cuenta', 'Mi cuenta (cambiar contraseña)']]; }
$sinMenu = ($sinMenu ?? false) || $usr === null; ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>StockControl · Control de inventario</title>
<link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="<?= $sinMenu ? 'sin-menu' : '' ?>">
<?php if (!$sinMenu): ?>
<aside class="lateral">
  <div class="marca"><span class="logo">SC</span><div><strong>StockControl</strong><small>Control de inventario</small></div></div>
  <nav>
    <?php foreach ($nav as $clave => [$url, $texto]): ?>
      <a href="<?= $url ?>" class="<?= $seccion === $clave ? 'activo' : '' ?>"><?= $texto ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="sesion"><a href="/cuenta" class="<?= $seccion === 'cuenta' ? 'activo' : '' ?>"><b><?= $e($usr->nombreUsuario) ?></b><br><small><?= $e($usr->rol->etiqueta()) ?></small></a>
   <form method="post" action="/logout"><input type="hidden" name="_token" value="<?= Sesion::token() ?>"><button class="btn btn-sec" type="submit">Cerrar sesión</button></form></div>
  <p class="pie-lateral">INF-382 · Proyecto 7<br>Datos de demostración ilustrativos</p>
</aside>
<?php endif; ?>
<main class="contenido">
  <?php foreach (Sesion::tomarFlash() as [$tipo, $msg]): ?>
    <div class="aviso aviso-<?= $e($tipo) ?>" role="status"><?= $e($msg) ?></div>
  <?php endforeach; ?>
  <?= $contenido ?>
</main>
<script src="/assets/js/app.js"></script>
</body>
</html>
