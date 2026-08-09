<?php
dashboard_header('Guest & Invitation Manager');
render_admin_assist_notice($wedding, current_user());
?>
<section class="guest-pro-hero panel">
  <div>
    <p class="eyebrow">Guest & RSVP Pro v4.6</p>
    <h2><?= e($wedding['title']) ?></h2>
    <p>Kelola daftar tamu, link personal, pengiriman WhatsApp, status dibuka, dan RSVP dari satu halaman.</p>
    <?php if ($wedding['status'] !== 'published'): ?><p class="draft-link-note"><strong>Catatan:</strong> link publik belum aktif sampai status undangan menjadi Published. Link preview hanya dapat dibuka pemilik akun.</p><?php endif; ?>
  </div>
  <div class="guest-head-actions">
    <a class="btn btn-outline" href="<?= e(base_url('dashboard/weddings/edit.php?id=' . $weddingId)) ?>">Kembali ke Builder</a>
    <a class="btn btn-outline" href="<?= e(base_url('dashboard/guests.php?wedding_id=' . $weddingId . '&download=template')) ?>">Template CSV</a>
    <a class="btn btn-primary" href="<?= e(base_url('dashboard/guests.php?wedding_id=' . $weddingId . '&download=export')) ?>">Export Data</a>
  </div>
</section>

<section class="stat-grid guest-stat-grid">
  <article><span>Total Tamu</span><strong><?= e((int)($stats['total'] ?? 0)) ?></strong><p><?= e((int)($stats['active_count'] ?? 0)) ?> link aktif</p></article>
  <article><span>Sudah Dikirim</span><strong><?= e((int)($stats['sent_count'] ?? 0)) ?></strong><p>Ditandai terkirim</p></article>
  <article><span>Sudah Dibuka</span><strong><?= e((int)($stats['viewed_count'] ?? 0)) ?></strong><p><?= e((int)($stats['open_count'] ?? 0)) ?> total kunjungan personal</p></article>
  <article><span>Belum Dibuka</span><strong><?= e(max(0, (int)($stats['total'] ?? 0) - (int)($stats['viewed_count'] ?? 0))) ?></strong><p>Perlu follow-up</p></article>
</section>

<section class="guest-manager-grid">
  <article class="panel">
    <div class="panel-head"><div><h2>Tambah Tamu</h2><p>Buat link personal dengan batas pax.</p></div></div>
    <form method="post" class="form-grid compact">
      <?= app_csrf_field() ?><input type="hidden" name="action" value="add">
      <label>Nama Tamu<input type="text" name="guest_name" maxlength="160" required placeholder="Bapak Andi & Keluarga"></label>
      <label>No. WhatsApp<input type="text" name="guest_phone" maxlength="40" placeholder="0812xxxxxxxx"></label>
      <label>Email<input type="email" name="guest_email" maxlength="160" placeholder="opsional@example.com"></label>
      <label>Grup<input type="text" name="guest_group" maxlength="80" placeholder="Keluarga / Teman / Kantor"></label>
      <label>Maksimal Pax<input type="number" name="max_pax" min="1" max="20" value="2"></label>
      <label class="full-span">Catatan<textarea name="notes" maxlength="2000" rows="2" placeholder="Catatan internal, nomor meja, atau kebutuhan khusus..."></textarea></label>
      <div class="form-actions full-span"><button class="btn btn-primary" type="submit">Tambah Tamu</button></div>
    </form>
  </article>
  <article class="panel">
    <div class="panel-head"><div><h2>Import CSV</h2><p>Import hingga 2.000 tamu sekaligus.</p></div></div>
    <form method="post" enctype="multipart/form-data" class="csv-import-box">
      <?= app_csrf_field() ?><input type="hidden" name="action" value="import">
      <label>Pilih File CSV<input type="file" name="csv_file" accept=".csv,text/csv" required></label>
      <small>Kolom: nama_tamu, whatsapp, email, grup, maksimal_pax, catatan. Pemisah koma atau titik koma didukung.</small>
      <button class="btn btn-primary" type="submit">Import Tamu</button>
    </form>
  </article>
</section>

<section class="panel">
  <form method="get" class="guest-filter-bar">
    <input type="hidden" name="wedding_id" value="<?= e($weddingId) ?>">
    <label>Cari<input type="search" name="q" value="<?= e($q) ?>" placeholder="Nama, WhatsApp, email..."></label>
    <label>Grup<select name="group"><option value="">Semua Grup</option><?php foreach ($groups as $item): ?><option value="<?= e($item) ?>" <?= $group===$item?'selected':'' ?>><?= e($item) ?></option><?php endforeach; ?></select></label>
    <label>Status<select name="view"><option value="">Semua Status</option><option value="viewed" <?= $view==='viewed'?'selected':'' ?>>Sudah Dibuka</option><option value="unviewed" <?= $view==='unviewed'?'selected':'' ?>>Belum Dibuka</option><option value="sent" <?= $view==='sent'?'selected':'' ?>>Sudah Dikirim</option><option value="unsent" <?= $view==='unsent'?'selected':'' ?>>Belum Dikirim</option><option value="active" <?= $view==='active'?'selected':'' ?>>Link Aktif</option><option value="inactive" <?= $view==='inactive'?'selected':'' ?>>Link Nonaktif</option></select></label>
    <div class="guest-filter-actions"><button class="btn btn-primary" type="submit">Terapkan</button><a class="btn btn-outline" href="<?= e(base_url('dashboard/guests.php?wedding_id=' . $weddingId)) ?>">Reset</a></div>
  </form>
</section>

<section class="panel">
  <form method="post" data-bulk-guest-form>
    <?= app_csrf_field() ?><input type="hidden" name="action" value="bulk">
    <div class="bulk-action-bar">
      <label><input type="checkbox" data-select-all-guests> Pilih Semua</label>
      <select name="bulk_action" required><option value="">Aksi Massal...</option><option value="activate">Aktifkan Link</option><option value="deactivate">Nonaktifkan Link</option><option value="mark_sent">Tandai Terkirim</option><option value="delete">Hapus</option></select>
      <button class="btn btn-outline" type="submit" data-bulk-submit>Jalankan</button>
      <span><?= e(count($guests)) ?> dari <?= e($totalFiltered) ?> data ditampilkan</span>
    </div>
    <div class="table-wrap guest-pro-table-wrap">
      <table class="guest-pro-table">
        <thead><tr><th></th><th>Tamu</th><th>Kontak & Grup</th><th>Undangan</th><th>Tracking</th><th>RSVP</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php if (!$guests): ?><tr><td colspan="7" class="empty">Tidak ada tamu yang sesuai filter.</td></tr><?php endif; ?>
        <?php foreach ($guests as $g):
          $link = $wedding['status'] === 'published' ? public_wedding_url($wedding['slug'], $g['personal_slug']) : preview_wedding_url($wedding['slug'], $g['personal_slug']);
          $waMessage = guest_invitation_message($wedding, $g, $link);
          $waUrl = $wedding['status'] === 'published' ? whatsapp_send_url((string)$g['guest_phone'], $waMessage) : '';
        ?>
          <tr>
            <td><input type="checkbox" name="guest_ids[]" value="<?= e($g['id']) ?>" data-guest-check></td>
            <td><strong><?= e($g['guest_name']) ?></strong><small>Max <?= e($g['max_pax']) ?> pax</small><?php if (!$g['is_invited']): ?><span class="badge badge-archived">Nonaktif</span><?php endif; ?></td>
            <td><span><?= e($g['guest_phone'] ?: '-') ?></span><small><?= e($g['guest_email'] ?: '-') ?></small><span class="guest-group-chip"><?= e($g['guest_group'] ?: 'Tanpa grup') ?></span></td>
            <td><div class="guest-link-cell"><input class="copy-input" value="<?= e($link) ?>" readonly><button class="btn btn-small" type="button" data-copy-value="<?= e($link) ?>">Copy</button></div><small><?= $g['sent_at'] ? 'Dikirim ' . e($g['sent_at']) : 'Belum ditandai terkirim' ?></small></td>
            <td><?php if ($g['first_viewed_at']): ?><span class="tracking-ok">Sudah dibuka</span><small><?= e($g['visit_count']) ?>× • terakhir <?= e($g['last_viewed_at']) ?></small><?php else: ?><span class="tracking-wait">Belum dibuka</span><?php endif; ?></td>
            <td><?php if ($g['attendance']): ?><span class="attendance-pill attendance-<?= e($g['attendance']) ?>"><?= e(str_replace('_',' ',ucwords($g['attendance'],'_'))) ?></span><small><?= e($g['rsvp_pax']) ?> pax • <?= e($g['rsvp_at']) ?></small><?php else: ?><span class="muted">Belum RSVP</span><?php endif; ?></td>
            <td class="guest-row-actions">
              <?php if ($waUrl): ?><button class="btn btn-small btn-whatsapp" type="button" data-send-whatsapp data-mark-url="<?= e(base_url('api/guest-mark-sent.php')) ?>" data-wedding-id="<?= e($weddingId) ?>" data-guest-id="<?= e($g['id']) ?>" data-csrf="<?= e(app_csrf_token()) ?>" data-wa-url="<?= e($waUrl) ?>">WhatsApp</button><?php endif; ?>
              <a class="btn btn-small btn-outline" href="<?= e(base_url('dashboard/guests.php?' . $filterQuery . '&edit_guest=' . $g['id'] . '#edit-guest')) ?>">Edit</a>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </form>
  <?php if ($totalPages > 1): ?>
    <nav class="guest-pagination" aria-label="Pagination tamu">
      <?php if ($page > 1): ?><a class="btn btn-small btn-outline" href="<?= e(base_url('dashboard/guests.php?' . $filterQuery . '&page=' . ($page - 1))) ?>">← Sebelumnya</a><?php endif; ?>
      <span>Halaman <?= e($page) ?> dari <?= e($totalPages) ?></span>
      <?php if ($page < $totalPages): ?><a class="btn btn-small btn-outline" href="<?= e(base_url('dashboard/guests.php?' . $filterQuery . '&page=' . ($page + 1))) ?>">Berikutnya →</a><?php endif; ?>
    </nav>
  <?php endif; ?>
</section>

<?php if ($editGuest): ?>
<section id="edit-guest" class="panel guest-selected-editor">
  <div class="panel-head"><div><p class="eyebrow">Edit Tamu</p><h2><?= e($editGuest['guest_name']) ?></h2><p>Perbarui data, batas pax, catatan, dan status link personal.</p></div><a class="btn btn-outline" href="<?= e(base_url('dashboard/guests.php?' . $filterQuery)) ?>">Tutup</a></div>
  <form method="post" class="form-grid compact">
    <?= app_csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="guest_id" value="<?= e($editGuest['id']) ?>">
    <label>Nama<input type="text" name="guest_name" maxlength="160" value="<?= e($editGuest['guest_name']) ?>" required></label>
    <label>WhatsApp<input type="text" name="guest_phone" maxlength="40" value="<?= e($editGuest['guest_phone']) ?>"></label>
    <label>Email<input type="email" name="guest_email" maxlength="160" value="<?= e($editGuest['guest_email']) ?>"></label>
    <label>Grup<input type="text" name="guest_group" maxlength="80" value="<?= e($editGuest['guest_group']) ?>"></label>
    <label>Max Pax<input type="number" name="max_pax" min="1" max="20" value="<?= e($editGuest['max_pax']) ?>"></label>
    <label class="check-row"><input type="checkbox" name="is_invited" value="1" <?= $editGuest['is_invited']?'checked':'' ?>> Link undangan aktif</label>
    <label class="full-span">Catatan<textarea name="notes" maxlength="2000" rows="3"><?= e($editGuest['notes']) ?></textarea></label>
    <div class="form-actions full-span"><button class="btn btn-primary" type="submit">Simpan Perubahan</button></div>
  </form>
  <div class="guest-danger-actions">
    <form method="post"><?= app_csrf_field() ?><input type="hidden" name="action" value="mark_sent"><input type="hidden" name="guest_id" value="<?= e($editGuest['id']) ?>"><button class="btn btn-outline" type="submit">Tandai Terkirim</button></form>
    <form method="post" onsubmit="return confirm('Hapus tamu ini beserta relasinya?')"><?= app_csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="guest_id" value="<?= e($editGuest['id']) ?>"><button class="btn btn-danger" type="submit">Hapus Tamu</button></form>
  </div>
</section>
<?php endif; ?>
<?php dashboard_footer(); ?>
