<?php
dashboard_header('System Check');
?>
<section class="panel">
  <div class="panel-head"><div><p class="eyebrow">Platform Diagnostics v<?= e(APP_VERSION) ?></p><h2><?= e($passed) ?>/<?= count($checks) ?> pemeriksaan lolos</h2><p>Periksa kesiapan upload media, database, security, konfigurasi produksi, database, upload media, serta lingkungan PHP pada XAMPP/cPanel.</p></div><a class="btn btn-outline" href="<?= e(base_url('dashboard/admin/packages.php')) ?>">Atur Paket</a></div>
  <div class="system-check-grid">
    <?php foreach ($checks as $check): ?>
      <article class="system-check-card <?= $check['ok'] ? 'is-ok' : 'is-error' ?>"><span><?= $check['ok'] ? '✓' : '!' ?></span><div><strong><?= e($check['label']) ?></strong><b><?= e($check['value']) ?></b><small><?= e($check['note']) ?></small></div></article>
    <?php endforeach; ?>
  </div>
</section>
<section class="panel">
  <div class="panel-head"><div><h2>Rekomendasi php.ini</h2><p>Setelah mengubah php.ini, restart Apache.</p></div></div>
  <pre class="code-block">file_uploads = On
upload_max_filesize = 20M
post_max_size = 100M
max_file_uploads = 20
memory_limit = 256M</pre>
</section>
<?php dashboard_footer(); ?>
