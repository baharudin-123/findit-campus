</div>
<a class="home-link" href="<?= url('index.php') ?>"><?= icon('home', 26) ?> Kembali ke Beranda</a>
<script>
document.querySelectorAll('[data-eye]').forEach(b => b.addEventListener('click', () => {
  const i = b.parentElement.querySelector('input'); i.type = i.type === 'password' ? 'text' : 'password';
}));
</script>
</body></html>
