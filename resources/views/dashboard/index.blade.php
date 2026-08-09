<?php
dashboard_header('Dashboard');
?>
<?php if ($isAdmin): ?>
  <section class="privacy-scope-banner" role="status">
    <div><strong>Mode Super Admin — Cakupan seluruh platform</strong><p>Ringkasan dan tabel platform di bawah hanya dapat dilihat oleh Super Admin. Akun user biasa selalu dibatasi ke data miliknya sendiri.</p></div>
    <a class="btn btn-outline" href="<?= e(base_url('dashboard/weddings/index.php?scope=mine')) ?>">Buka Undangan Saya</a>
  </section>
<?php endif; ?>

<section class="stat-grid">
  <?php if ($isAdmin): ?>
    <article><span>Total User</span><strong><?= e($stats['users']) ?></strong><p>Akun user terdaftar</p></article>
    <article><span>Total Undangan</span><strong><?= e($stats['weddings']) ?></strong><p>Semua undangan platform</p></article>
    <article><span>Published</span><strong><?= e($stats['published']) ?></strong><p>Undangan aktif publik</p></article>
    <article><span>Total RSVP</span><strong><?= e($stats['rsvps']) ?></strong><p>Konfirmasi dari seluruh platform</p></article>
  <?php else: ?>
    <article><span>Paket</span><strong><?= e($stats['users']) ?></strong><p>Limit undangan: <?= ((int)$user['max_weddings'] < 0) ? 'Unlimited' : e($user['max_weddings']) ?></p></article>
    <article><span>Undangan</span><strong><?= e($stats['weddings']) ?></strong><p>Total undangan Anda</p></article>
    <article><span>Published</span><strong><?= e($stats['published']) ?></strong><p>Siap dibagikan ke tamu</p></article>
    <article><span>RSVP</span><strong><?= e($stats['rsvps']) ?></strong><p>Total konfirmasi tamu Anda</p></article>
  <?php endif; ?>
</section>


<section class="panel dashboard-billing-quick">
  <div>
    <p class="eyebrow"><?= $isAdmin ? 'Billing Control' : 'Paket & Langganan' ?></p>
    <h2><?= $isAdmin ? 'Verifikasi pembayaran dan aktivasi paket' : 'Paket aktif: ' . e($user['package_name'] ?? 'Free') ?></h2>
    <p><?= $isAdmin ? 'Kelola invoice manual, bukti transfer, dan masa aktif paket user dari satu halaman.' : (!empty($user['package_expires_at']) ? 'Aktif sampai ' . e(date('d M Y H:i', strtotime((string)$user['package_expires_at']))) : e(package_duration_label($user))) ?></p>
  </div>
  <a class="btn btn-primary" href="<?= e(base_url($isAdmin ? 'dashboard/admin/billing.php' : 'dashboard/billing.php')) ?>"><?= $isAdmin ? 'Buka Billing Admin' : 'Lihat Paket & Invoice' ?></a>
</section>


<section class="panel dashboard-notification-quick">
  <div class="panel-head">
    <div>
      <p class="eyebrow">Notification Center v<?= e(APP_VERSION) ?></p>
      <h2>Notifikasi terbaru<?= $dashboardUnreadNotifications ? ' · ' . e($dashboardUnreadNotifications) . ' belum dibaca' : '' ?></h2>
      <p>Invoice, pembayaran, dan pengingat paket tampil langsung di dashboard.</p>
    </div>
    <a class="btn btn-outline" href="<?= e(base_url('dashboard/notifications.php')) ?>">Lihat Semua Notifikasi</a>
  </div>
  <div class="dashboard-notification-list">
    <?php if (!$dashboardNotifications): ?><div class="empty">Belum ada notifikasi untuk akun ini.</div><?php endif; ?>
    <?php foreach ($dashboardNotifications as $notification): ?>
      <a class="dashboard-notification-item <?= !(int)$notification['is_read'] ? 'is-unread' : '' ?>" href="<?= e(base_url('dashboard/notifications.php')) ?>">
        <span><?= e(notification_type_label((string)$notification['type'])) ?></span>
        <div><strong><?= e($notification['title']) ?></strong><small><?= e(limit_text((string)$notification['message'], 110)) ?></small></div>
        <time><?= e(date('d M H:i', strtotime((string)$notification['created_at']))) ?></time>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<section class="panel dashboard-template-quickstart">
  <div>
    <p class="eyebrow">Quick Start v<?= e(APP_VERSION) ?></p>
    <h2>Mulai lebih cepat dengan Template Library</h2>
    <p>Pilih layout siap pakai, lalu sesuaikan konten, typography, warna, media, dan urutan block di True Visual Builder.</p>
  </div>
  <div class="guest-head-actions">
    <a class="btn btn-outline" href="<?= e(base_url('dashboard/templates.php')) ?>">Lihat Template</a>
    <a class="btn btn-primary" href="<?= e(base_url('dashboard/weddings/create.php')) ?>">Mulai Kosong</a>
  </div>
</section>

<section class="panel">
  <div class="panel-head">
    <div><h2><?= $isAdmin ? 'Undangan Terbaru Platform' : 'Undangan Terbaru Anda' ?></h2><p><?= $isAdmin ? 'Tampilan administrasi seluruh tenant. Bagian ini tidak tersedia untuk user biasa.' : 'Hanya undangan milik akun Anda yang ditampilkan.' ?></p></div>
    <a class="btn btn-outline" href="<?= e(base_url('dashboard/weddings/index.php?scope=' . ($isAdmin ? 'all' : 'mine'))) ?>"><?= $isAdmin ? 'Semua Undangan Platform' : 'Lihat Semua' ?></a>
  </div>
  <?php $dashboardWeddingTable($recent, $user, $isAdmin); ?>
</section>

<?php if ($isAdmin): ?>
<section class="panel">
  <div class="panel-head">
    <div><h2>Undangan Saya</h2><p>Undangan yang dibuat dengan akun Super Admin ini sendiri.</p></div>
    <a class="btn btn-outline" href="<?= e(base_url('dashboard/weddings/index.php?scope=mine')) ?>">Kelola Milik Saya</a>
  </div>
  <?php $dashboardWeddingTable($myRecent, $user, false); ?>
</section>
<?php endif; ?>
@include('shared.invitation-preview-modal')
<?php dashboard_footer(); ?>
