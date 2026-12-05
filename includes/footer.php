</main>
<?php $u = current_user(); ?>
<div class="modal" id="modal" hidden><div class="modal-box" id="modal-box"></div></div>
<script>
const M = document.getElementById('modal'), B = document.getElementById('modal-box');
function openModal(h, cls) { B.className = 'modal-box ' + (cls || ''); B.innerHTML = '<button type="button" class="x" onclick="closeModal()" aria-label="Tutup">&times;</button>' + h; M.hidden = false; }
function closeModal() { M.hidden = true; }
M.addEventListener('click', e => { if (e.target === M) closeModal(); });
<?php if ($u): ?>
const dd = document.getElementById('dd');
document.getElementById('btn-profile').addEventListener('click', e => { e.stopPropagation(); dd.hidden = !dd.hidden; });
document.addEventListener('click', () => { dd.hidden = true; });
document.getElementById('btn-logout').addEventListener('click', () => openModal(
  `<h3>Konfirmasi Logout</h3><div style="color:#745c88"><?= icon('logout', 90) ?></div><p><b>Apakah Anda yakin ingin keluar dari akun?</b></p>
   <div class="row-btn"><button type="button" class="btn outline" onclick="closeModal()">Batal</button>
   <form method="post" action="<?= url('logout.php') ?>"><?= csrf_field() ?><button class="btn">Logout</button></form></div>`));
<?php else: ?>
document.addEventListener('click', e => {
  const a = e.target.closest('a[href*="detail.php"],a[href*="lapor.php"],a[href*="klaim.php"]');
  if (a) { e.preventDefault(); openModal(`<svg viewBox="0 0 200 100" width="190" height="95" aria-hidden="true"><path d="M2 78c14-18 40-22 62-18 18-10 46-8 62 2 22-2 52 4 72 16-8 12-40 20-96 20S4 90 2 78z" fill="#6fc7bf"/><path d="M128 62l22-34 14 14 12-10 20 30z" fill="#2f4f4f"/><path d="M52 70c0-18 8-34 24-34s24 16 24 34z" fill="#f2f6f6"/><rect x="58" y="44" width="36" height="9" rx="3" fill="#a5e0d9"/><rect x="68" y="26" width="16" height="12" rx="3" fill="#e4eded"/><path d="M56 70l-8 18M96 70l8 18M76 70v18" stroke="#c9d6d6" stroke-width="4" stroke-linecap="round"/></svg><p>Silahkan login terlebih dahulu untuk melihat detail barang atau melapor</p><a class="btn" href="<?= url('login.php') ?>">Login</a>`, 'login-pop'); }
});
<?php endif; ?>
</script>
</body></html>
