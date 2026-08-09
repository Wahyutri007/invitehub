<?php
dashboard_header('Akun Demo');
$flashes = get_flashes();
?>
<section class="panel narrow-panel">
  <h1>Provision Akun Demo</h1>
  <?php foreach ($flashes as $f): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endforeach; ?>
  <p>Gunakan halaman ini melalui akun Super Admin asli setelah <code>DEMO_MODE</code> diaktifkan. Password tidak ditampilkan di halaman admin; nilainya mengikuti <code>.env</code>.</p>
  <dl class="summary-list"><dt>User Demo</dt><dd><?= e(DEMO_USER_EMAIL) ?></dd><dt>Admin Demo</dt><dd><?= e(DEMO_ADMIN_EMAIL) ?></dd><dt>Status</dt><dd><?= DEMO_MODE ? 'Aktif' : 'Nonaktif' ?></dd></dl>
  <form method="post" onsubmit="return confirm('Buat atau reset kedua akun demo sekarang?')"><?= app_csrf_field() ?><button class="btn btn-primary" type="submit" <?= (DEMO_MODE && DEMO_CONFIG_READY) ? '' : 'disabled' ?>>Buat / Reset Akun Demo</button></form>
</section>
<?php dashboard_footer(); ?>
