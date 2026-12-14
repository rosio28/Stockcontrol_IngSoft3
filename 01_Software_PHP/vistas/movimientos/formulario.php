<?php use StockControl\Http\{Vista, Sesion}; $e = [Vista::class, 'e'];
$campoError = fn(string $k) => isset($errores[$k]) ? '<small class="error">' . $e($errores[$k]) . '</small>' : ''; ?>
<header class="cabecera"><div><h1>Registrar movimiento de stock</h1><p class="sub">Entradas y salidas. No se permite stock negativo ni retirar más de lo disponible.</p></div></header>
<?php if (isset($errores['_'])): ?><div class="aviso aviso-error"><?= $e($errores['_']) ?></div><?php endif; ?>
<section class="rejilla2">
<form class="tarjeta formulario una-col" method="post" action="/movimientos" novalidate>
  <input type="hidden" name="_token" value="<?= Sesion::token() ?>">
  <div class="campo"><label for="id_producto">Producto *</label><select id="id_producto" name="id_producto"><option value="">Seleccione…</option>
    <?php foreach ($productos as ['producto' => $p, 'estado' => $est]): ?><option value="<?= $p->id ?>" data-stock="<?= $p->stock ?>" <?= (string)($m['id_producto'] ?? '') === (string)$p->id ? 'selected' : '' ?>><?= $e($p->codigo . ' · ' . $p->nombre) ?> (stock <?= $p->stock ?>)</option><?php endforeach; ?></select><?= $campoError('id_producto') ?></div>
  <div class="campo"><label for="codigo_producto">O escriba el código del producto</label><input id="codigo_producto" name="codigo_producto" list="lista-codigos" maxlength="30" autocomplete="off" value="<?= $e($m['codigo_producto'] ?? '') ?>"><small class="ayuda">Si llena este campo se usa en lugar de la lista. Un código inexistente se rechaza con «Producto no encontrado».</small>
    <datalist id="lista-codigos"><?php foreach ($productos as ['producto' => $p]): ?><option value="<?= $e($p->codigo) ?>"><?php endforeach; ?></datalist></div>
  <div class="campo"><label>Tipo *</label><div class="segmento">
    <label><input type="radio" name="tipo" value="ENTRADA" <?= ($m['tipo'] ?? 'ENTRADA') === 'ENTRADA' ? 'checked' : '' ?>> Entrada</label>
    <label><input type="radio" name="tipo" value="SALIDA" <?= ($m['tipo'] ?? '') === 'SALIDA' ? 'checked' : '' ?>> Salida</label></div><?= $campoError('tipo') ?></div>
  <div class="campo"><label for="cantidad">Cantidad *</label><input id="cantidad" name="cantidad" type="number" min="1" step="1" required value="<?= $e($m['cantidad'] ?? '') ?>"><?= $campoError('cantidad') ?><small id="ayuda-stock" class="ayuda"></small></div>
  <div class="campo"><label for="motivo">Motivo / referencia</label><input id="motivo" name="motivo" maxlength="200" value="<?= $e($m['motivo'] ?? '') ?>"><?= $campoError('motivo') ?></div>
  <div class="campo acciones"><button class="btn" type="submit">Registrar</button></div>
</form>
<article class="tarjeta"><h2>Movimientos recientes</h2>
<?php if (!$recientes): ?><p class="vacio">Sin movimientos.</p><?php else: ?><ul class="lista"><?php foreach ($recientes as $r): ?>
  <li><span><b><?= $e($r['codigo']) ?></b> <?= $e($r['producto']) ?></span><span><span class="chip chip-<?= strtolower($r['tipo']) ?>"><?= $e($r['tipo']) ?></span> <?= $r['cantidad'] ?> → <b><?= $r['stock_resultante'] ?></b></span></li><?php endforeach; ?></ul><?php endif; ?></article>
</section>
