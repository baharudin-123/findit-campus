/* Modal: tombol dengan data-open="id-template" membuka isi <template id="..."> */
(function () {
  var ov = document.getElementById('ov'), md = document.getElementById('md');
  function close() { ov.hidden = true; md.innerHTML = ''; }
  function open(id) {
    var t = document.getElementById(id); if (!t) return;
    md.innerHTML = ''; md.appendChild(t.content.cloneNode(true)); ov.hidden = false; wire(md);
  }
  function wire(root) {
    root.querySelectorAll('[data-drop]').forEach(function (inp) {
      inp.addEventListener('change', function () {
        var d = inp.closest('.drop'); if (!inp.files.length) return;
        d.classList.add('ok'); d.querySelector('span').textContent = 'Foto dipilih: ' + inp.files[0].name;
      });
    });
    root.querySelectorAll('[data-confirm]').forEach(function (f) {
      f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
    });
  }
  document.addEventListener('click', function (e) {
    var o = e.target.closest('[data-open]');
    if (o) { e.preventDefault(); open(o.dataset.open); return; }
    if (e.target === ov || e.target.closest('[data-x]')) { if (!ov.hidden) close(); }
    var menu = document.getElementById('menu'), av = document.getElementById('av');
    if (menu) { if (av && av.contains(e.target) && !menu.contains(e.target)) menu.hidden = !menu.hidden; else if (!menu.contains(e.target)) menu.hidden = true; }
    var eye = e.target.closest('[data-eye]');
    if (eye) { var i = eye.parentElement.querySelector('input'); i.type = i.type === 'password' ? 'text' : 'password'; }
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !ov.hidden) close(); });
  wire(document);
})();
