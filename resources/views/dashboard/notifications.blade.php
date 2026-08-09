<?php
dashboard_header('Notifikasi');
?>
<section class="panel notification-hero">
  <div class="panel-head notification-hero-head">
    <div>
      <p class="eyebrow">Notification Center v<?= e(APP_VERSION) ?></p>
      <h2>Semua aktivitas penting dalam satu tempat</h2>
      <p>Pantau invoice, bukti pembayaran, persetujuan paket, penolakan, dan pengingat masa aktif akun.</p>
    </div>
    <div class="notification-hero-count">
      <span>Belum dibaca</span>
      <strong><?= e($unread) ?></strong>
    </div>
  </div>
  <div class="notification-toolbar">
    <div class="notification-filters">
      <a class="btn btn-small <?= $filter === 'all' ? 'btn-primary' : 'btn-outline' ?>" href="<?= e(base_url('dashboard/notifications.php?filter=all')) ?>">Semua</a>
      <a class="btn btn-small <?= $filter === 'unread' ? 'btn-primary' : 'btn-outline' ?>" href="<?= e(base_url('dashboard/notifications.php?filter=unread')) ?>">Belum Dibaca<?= $unread ? ' (' . e($unread) . ')' : '' ?></a>
    </div>
    <div class="notification-actions">
      <?php if ($unread > 0): ?>
        <form method="post" class="inline-form">
          <?= app_csrf_field() ?><input type="hidden" name="action" value="mark_all">
          <button class="btn btn-small btn-outline" type="submit">Tandai Semua Dibaca</button>
        </form>
      <?php endif; ?>
      <form method="post" class="inline-form" onsubmit="return confirm('Hapus semua notifikasi yang sudah dibaca?')">
        <?= app_csrf_field() ?><input type="hidden" name="action" value="delete_read">
        <button class="btn btn-small btn-outline" type="submit">Bersihkan yang Dibaca</button>
      </form>
    </div>
  </div>
</section>

<section class="notification-list">
  <?php if (!$notifications): ?>
    <article class="panel notification-empty">
      <strong>Belum ada notifikasi</strong>
      <p>Aktivitas invoice, pembayaran, dan masa aktif paket akan muncul di sini.</p>
    </article>
  <?php endif; ?>

  <?php foreach ($notifications as $notification): ?>
    <?php
      $type = (string)$notification['type'];
      $icon = $iconMap[$type] ?? 'i';
      $isUnread = !(int)$notification['is_read'];
      $hasAction = trim((string)($notification['action_url'] ?? '')) !== '';
    ?>
    <article class="notification-card <?= $isUnread ? 'is-unread' : '' ?>">
      <div class="notification-icon notification-icon-<?= e($type) ?>"><?= e($icon) ?></div>
      <div class="notification-copy">
        <div class="notification-meta">
          <span><?= e(notification_type_label($type)) ?></span>
          <time datetime="<?= e(date('c', strtotime((string)$notification['created_at']))) ?>"><?= e(date('d M Y H:i', strtotime((string)$notification['created_at']))) ?></time>
        </div>
        <h3><?= e($notification['title']) ?></h3>
        <p><?= nl2br(e($notification['message'])) ?></p>
        <?php if ($hasAction): ?>
          <form method="post" class="notification-open-form">
            <?= app_csrf_field() ?>
            <input type="hidden" name="action" value="open_notification">
            <input type="hidden" name="notification_id" value="<?= e($notification['id']) ?>">
            <button class="btn btn-small <?= $isUnread ? 'btn-primary' : 'btn-outline' ?>" type="submit">Buka Detail</button>
          </form>
        <?php elseif ($isUnread): ?>
          <form method="post" class="notification-open-form">
            <?= app_csrf_field() ?>
            <input type="hidden" name="action" value="open_notification">
            <input type="hidden" name="notification_id" value="<?= e($notification['id']) ?>">
            <button class="btn btn-small btn-outline" type="submit">Tandai Dibaca</button>
          </form>
        <?php endif; ?>
      </div>
      <?php if ($isUnread): ?><span class="notification-unread-dot" title="Belum dibaca"></span><?php endif; ?>
    </article>
  <?php endforeach; ?>
</section>

<?php if ($pages > 1): ?>
<nav class="notification-pagination" aria-label="Pagination notifikasi">
  <?php if ($page > 1): ?><a class="btn btn-small btn-outline" href="<?= e(base_url('dashboard/notifications.php?filter=' . $filter . '&page=' . ($page - 1))) ?>">← Sebelumnya</a><?php endif; ?>
  <span>Halaman <?= e($page) ?> dari <?= e($pages) ?></span>
  <?php if ($page < $pages): ?><a class="btn btn-small btn-outline" href="<?= e(base_url('dashboard/notifications.php?filter=' . $filter . '&page=' . ($page + 1))) ?>">Berikutnya →</a><?php endif; ?>
</nav>
<?php endif; ?>
<?php dashboard_footer(); ?>
