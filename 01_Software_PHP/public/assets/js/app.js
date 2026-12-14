// Confirmaciones y ayuda contextual del formulario de movimientos (mejora progresiva).
document.addEventListener('submit', function (ev) {
  var b = ev.submitter;
  if (b && b.dataset && b.dataset.confirmar && !window.confirm(b.dataset.confirmar)) { ev.preventDefault(); }
});
(function () {
  var sel = document.getElementById('id_producto'), cant = document.getElementById('cantidad'), ayuda = document.getElementById('ayuda-stock');
  if (!sel || !cant || !ayuda) { return; }
  function actualizar() {
    var o = sel.options[sel.selectedIndex], tipo = document.querySelector('input[name=tipo]:checked');
    if (!o || !o.dataset.stock) { ayuda.textContent = ''; return; }
    var stock = parseInt(o.dataset.stock, 10), c = parseInt(cant.value, 10);
    var txt = 'Stock actual: ' + stock + '.';
    if (tipo && tipo.value === 'SALIDA' && c > stock) { txt += ' La salida excede el stock disponible.'; }
    ayuda.textContent = txt;
  }
  sel.addEventListener('change', actualizar); cant.addEventListener('input', actualizar);
  document.querySelectorAll('input[name=tipo]').forEach(function (r) { r.addEventListener('change', actualizar); });
  actualizar();
})();
