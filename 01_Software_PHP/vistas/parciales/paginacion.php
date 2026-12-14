<?php /** @var array $res */ if ($res['paginas'] > 1):
  $q = $_GET; ?>
<nav class="paginacion" aria-label="Paginación">
  <?php for ($i = 1; $i <= $res['paginas']; $i++): $q['pagina'] = $i; ?>
    <a href="?<?= htmlspecialchars(http_build_query($q)) ?>" class="<?= $i === $res['pagina'] ? 'activo' : '' ?>"><?= $i ?></a>
  <?php endfor; ?>
</nav>
<?php endif; ?>
