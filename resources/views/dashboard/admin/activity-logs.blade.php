<?php
dashboard_header('Audit Aktivitas');
?>
<section class="panel audit-log-hero">
  <div class="panel-head">
    <div>
      <p class="eyebrow">Production Audit Trail v<?= e(APP_VERSION) ?></p>
      <h2>Jejak aktivitas penting platform</h2>
      <p>Memantau login, perubahan user, publikasi, builder, privasi, dan aktivitas administratif tanpa menampilkan data sensitif seperti password atau token.</p>
    </div>
    <span class="badge badge-active"><?= e($total) ?> aktivitas</span>
  </div>
</section>

<section class="panel">
  <form method="get" class="audit-filter-form">
    <label>Cari Aksi<input type="search" name="action" value="<?= e($actionFilter) ?>" placeholder="contoh: auth.login"></label>
    <label>User<select name="user_id"><option value="0">Semua User</option><?php foreach ($users as $u): ?><option value="<?= e($u['id']) ?>" <?= $userFilter === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?> — <?= e($u['email']) ?></option><?php endforeach; ?></select></label>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Filter</button><a class="btn btn-outline" href="<?= e(base_url('dashboard/admin/activity-logs.php')) ?>">Reset</a></div>
  </form>
</section>

<section class="panel">
  <div class="table-wrap">
    <table class="audit-log-table">
      <thead><tr><th>Waktu</th><th>Aktor</th><th>Aksi</th><th>Target</th><th>Deskripsi</th><th>IP</th></tr></thead>
      <tbody>
      <?php if (!$logs): ?><tr><td colspan="6" class="empty">Belum ada aktivitas yang sesuai filter.</td></tr><?php endif; ?>
      <?php foreach ($logs as $log): ?>
        <tr>
          <td><strong><?= e(date('d M Y', strtotime((string)$log['created_at']))) ?></strong><br><small><?= e(date('H:i:s', strtotime((string)$log['created_at']))) ?></small></td>
          <td><?= e($log['user_name'] ?: 'Publik/Sistem') ?><br><small><?= e($log['user_email'] ?: '-') ?></small></td>
          <td><code><?= e($log['action']) ?></code></td>
          <td><?= e($log['entity_type'] ?: '-') ?><?= !empty($log['entity_id']) ? ' #' . e($log['entity_id']) : '' ?></td>
          <td><?= e($log['description'] ?: '-') ?></td>
          <td><small><?= e($log['ip_address'] ?: '-') ?></small></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pages > 1): ?>
    <nav class="pagination" aria-label="Halaman audit log">
      <?php for ($i = 1; $i <= $pages && $i <= 20; $i++): ?>
        <a class="<?= $i === $page ? 'is-active' : '' ?>" href="<?= e(base_url('dashboard/admin/activity-logs.php?' . http_build_query(['action'=>$actionFilter,'user_id'=>$userFilter,'page'=>$i]))) ?>"><?= e($i) ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
</section>
<?php dashboard_footer(); ?>
