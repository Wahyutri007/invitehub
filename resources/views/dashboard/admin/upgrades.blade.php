<?php
dashboard_header('Upgrade Sistem');
?>
<section class="panel upgrade-hero-panel">
  <div class="panel-head upgrade-hero-head">
    <div>
      <p class="eyebrow">Database Upgrade Center v<?= e(APP_VERSION) ?></p>
      <h2>Upgrade database langsung dari panel admin</h2>
      <p>Jalankan migrasi, perbaikan schema, dan pemeriksaan kesehatan tanpa membuka phpMyAdmin atau menyalin SQL secara manual.</p>
    </div>
    <div class="upgrade-action-group">
      <form method="post" class="inline-form" onsubmit="return confirm('Jalankan semua upgrade database yang belum diterapkan? Pastikan backup database tersedia.');">
        <?= app_csrf_field() ?>
        <input type="hidden" name="action" value="run_pending">
        <button class="btn btn-primary" type="submit">Jalankan Upgrade</button>
      </form>
      <form method="post" class="inline-form" onsubmit="return confirm('Periksa dan jalankan ulang seluruh migrasi idempotent untuk memperbaiki schema?');">
        <?= app_csrf_field() ?>
        <input type="hidden" name="action" value="repair_all">
        <button class="btn btn-outline" type="submit">Periksa & Perbaiki Semua</button>
      </form>
    </div>
  </div>
  <div class="upgrade-warning">
    <strong>Catatan keamanan</strong>
    <p>Upgrade dibuat idempotent dan aman dijalankan ulang. Namun backup database tetap disarankan sebelum perubahan besar atau sebelum upload versi aplikasi baru.</p>
  </div>
</section>

<section class="upgrade-stat-grid">
  <article class="panel">
    <span>Versi Aplikasi</span>
    <strong>v<?= e(APP_VERSION) ?></strong>
    <p>Versi file aplikasi yang sedang aktif.</p>
  </article>
  <article class="panel">
    <span>Siap</span>
    <strong><?= e($readyCount) ?></strong>
    <p>Migrasi sehat dan telah tersedia.</p>
  </article>
  <article class="panel">
    <span>Perlu Tindakan</span>
    <strong><?= e($pendingCount) ?></strong>
    <p>Migrasi belum tercatat atau perlu diperbaiki.</p>
  </article>
  <article class="panel <?= $health['healthy'] ? 'upgrade-health-ok' : 'upgrade-health-warn' ?>">
    <span>Kesehatan Database</span>
    <strong><?= e($health['passed']) ?>/<?= e($health['total']) ?></strong>
    <p><?= $health['healthy'] ? 'Semua pemeriksaan lulus.' : 'Ada komponen yang memerlukan perbaikan.' ?></p>
  </article>
</section>

<section class="panel">
  <div class="panel-head">
    <div>
      <h2>Status Migrasi</h2>
      <p>Status schema akan diperiksa langsung dari database, bukan hanya berdasarkan catatan versi.</p>
    </div>
  </div>
  <div class="upgrade-migration-list">
    <?php foreach ($states as $state): ?>
      <article class="upgrade-migration-card status-<?= e($state['status']) ?>">
        <div class="upgrade-migration-icon">
          <?= $state['status'] === 'ready' ? '✓' : ($state['status'] === 'repair' ? '!' : '↑') ?>
        </div>
        <div class="upgrade-migration-copy">
          <div class="upgrade-migration-title">
            <strong><?= e($state['title']) ?></strong>
            <span>v<?= e($state['version']) ?></span>
          </div>
          <p><?= e($state['description']) ?></p>
          <small><?= e($state['key']) ?><?= $state['applied_at'] ? ' · tercatat ' . e(date('d M Y H:i', strtotime($state['applied_at']))) : '' ?></small>
        </div>
        <div class="upgrade-migration-status">
          <?php if ($state['status'] === 'ready'): ?>
            <span class="badge badge-active">Siap</span>
          <?php elseif ($state['status'] === 'repair'): ?>
            <span class="badge badge-archived">Perlu perbaikan</span>
          <?php else: ?>
            <span class="badge badge-pending">Belum diterapkan</span>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="two-col upgrade-health-layout">
  <article class="panel">
    <div class="panel-head">
      <div><h2>Pemeriksaan Kesehatan</h2><p>Komponen penting yang harus tersedia.</p></div>
    </div>
    <div class="upgrade-check-list">
      <?php foreach ($health['checks'] as $check): ?>
        <div class="upgrade-check-item <?= $check['ok'] ? 'is-ok' : 'is-failed' ?>">
          <span><?= $check['ok'] ? '✓' : '×' ?></span>
          <strong><?= e($check['label']) ?></strong>
          <small><?= $check['ok'] ? 'Siap' : 'Belum siap' ?></small>
        </div>
      <?php endforeach; ?>
    </div>
  </article>

  <article class="panel">
    <div class="panel-head">
      <div><h2>Riwayat Upgrade</h2><p>Aktivitas upgrade database terbaru.</p></div>
    </div>
    <?php if (!$runs): ?>
      <div class="empty">Belum ada upgrade yang dijalankan melalui panel.</div>
    <?php else: ?>
      <div class="upgrade-run-list">
        <?php foreach ($runs as $run): ?>
          <article>
            <div>
              <strong>v<?= e($run['app_version']) ?></strong>
              <small><?= e($run['actor_name'] ?: 'Sistem') ?> · <?= e(date('d M Y H:i', strtotime($run['created_at']))) ?></small>
            </div>
            <div class="upgrade-run-meta">
              <span class="badge <?= $run['status'] === 'success' ? 'badge-active' : ($run['status'] === 'failed' ? 'badge-archived' : 'badge-pending') ?>"><?= e($run['status']) ?></span>
              <small><?= e($run['applied_count']) ?> diterapkan · <?= e($run['skipped_count']) ?> dilewati</small>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </article>
</section>
<?php dashboard_footer(); ?>
