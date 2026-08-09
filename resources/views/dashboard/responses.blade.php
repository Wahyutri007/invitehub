<?php
dashboard_header('RSVP & Response Center');
render_admin_assist_notice($wedding, current_user());
?>
<section class="response-pro-head panel">
  <div><p class="eyebrow">Guest & RSVP Pro v4.6</p><h2><?= e($wedding['title']) ?></h2><p>Pantau konfirmasi kehadiran, jumlah pax, dan moderasi ucapan tamu.</p></div>
  <div class="guest-head-actions"><a class="btn btn-outline" href="<?= e(base_url('dashboard/guests.php?wedding_id='.$weddingId)) ?>">Kelola Tamu</a><a class="btn btn-outline" href="<?= e(base_url('dashboard/responses.php?wedding_id='.$weddingId.'&download=comments')) ?>">Export Ucapan</a><a class="btn btn-outline" href="<?= e(base_url('dashboard/responses.php?wedding_id='.$weddingId.'&download=gifts')) ?>">Export Gift</a><a class="btn btn-primary" href="<?= e(base_url('dashboard/responses.php?wedding_id='.$weddingId.'&download=rsvp')) ?>">Export RSVP</a></div>
</section>

<section class="stat-grid response-stat-grid">
  <article><span>Respons Masuk</span><strong><?= e((int)($summary['total']??0)) ?></strong><p><?= e($responseRate) ?>% dari daftar tamu</p></article>
  <article><span>Hadir</span><strong><?= e((int)($summary['hadir']??0)) ?></strong><p><?= e((int)($summary['pax']??0)) ?> estimasi pax</p></article>
  <article><span>Tidak Hadir</span><strong><?= e((int)($summary['tidak_hadir']??0)) ?></strong><p>Konfirmasi tidak hadir</p></article>
  <article><span>Masih Ragu</span><strong><?= e((int)($summary['ragu']??0)) ?></strong><p>Perlu follow-up</p></article>
</section>

<section class="panel">
  <form method="get" class="guest-filter-bar">
    <input type="hidden" name="wedding_id" value="<?= e($weddingId) ?>">
    <label>Cari<input type="search" name="q" value="<?= e($q) ?>" placeholder="Nama, WhatsApp, grup..."></label>
    <label>Kehadiran<select name="attendance"><option value="">Semua Status</option><option value="hadir" <?= $attendance==='hadir'?'selected':'' ?>>Hadir</option><option value="tidak_hadir" <?= $attendance==='tidak_hadir'?'selected':'' ?>>Tidak Hadir</option><option value="ragu" <?= $attendance==='ragu'?'selected':'' ?>>Ragu</option></select></label>
    <div class="guest-filter-actions"><button class="btn btn-primary" type="submit">Filter</button><a class="btn btn-outline" href="<?= e(base_url('dashboard/responses.php?wedding_id='.$weddingId)) ?>">Reset</a></div>
  </form>
</section>

<section class="panel">
  <div class="panel-head"><div><h2>Data RSVP</h2><p>Data terbaru tampil paling atas. RSVP dari link personal akan diperbarui, bukan diduplikasi.</p></div></div>
  <div class="table-wrap"><table class="response-table"><thead><tr><th>Tamu</th><th>Kontak</th><th>Status</th><th>Pax</th><th>Pesan</th><th>Diperbarui</th><th>Aksi</th></tr></thead><tbody>
    <?php if (!$rsvps): ?><tr><td colspan="7" class="empty">Belum ada RSVP yang sesuai filter.</td></tr><?php endif; ?>
    <?php foreach ($rsvps as $r): ?><tr>
      <td><strong><?= e($r['guest_name']) ?></strong><small><?= e($r['guest_group'] ?: 'Tamu umum') ?></small></td>
      <td><span><?= e($r['guest_phone'] ?: '-') ?></span><small><?= e($r['guest_email'] ?: '-') ?></small></td>
      <td><span class="attendance-pill attendance-<?= e($r['attendance']) ?>"><?= e(str_replace('_',' ',ucwords($r['attendance'],'_'))) ?></span></td>
      <td><strong><?= e($r['pax']) ?></strong><?php if ($r['max_pax']): ?><small>dari max <?= e($r['max_pax']) ?></small><?php endif; ?></td>
      <td><?= nl2br(e($r['message'] ?: '-')) ?></td><td><?= e($r['updated_at']) ?></td>
      <td><form method="post" action="<?= e(base_url('dashboard/responses.php?'.$filterQuery)) ?>" onsubmit="return confirm('Hapus RSVP ini?')"><?= app_csrf_field() ?><input type="hidden" name="action" value="delete_rsvp"><input type="hidden" name="rsvp_id" value="<?= e($r['id']) ?>"><button class="btn btn-small btn-danger" type="submit">Hapus</button></form></td>
    </tr><?php endforeach; ?>
  </tbody></table></div>
</section>

<section class="panel gift-response-panel">
  <div class="panel-head"><div><h2>Konfirmasi Gift</h2><p>Verifikasi transfer, QRIS, e-wallet, dan pengiriman hadiah fisik dari tamu.</p></div><span class="badge"><?= e((int)($giftSummary['total'] ?? 0)) ?> konfirmasi</span></div>
  <div class="gift-response-summary"><span>Menunggu <strong><?= e((int)($giftSummary['pending'] ?? 0)) ?></strong></span><span>Terverifikasi <strong><?= e((int)($giftSummary['verified'] ?? 0)) ?></strong></span><span>Ditolak <strong><?= e((int)($giftSummary['rejected'] ?? 0)) ?></strong></span></div>
  <div class="table-wrap"><table class="response-table"><thead><tr><th>Pengirim</th><th>Jenis & Tujuan</th><th>Nilai / Hadiah</th><th>Bukti</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    <?php if (!$giftConfirmations): ?><tr><td colspan="6" class="empty">Belum ada konfirmasi hadiah.</td></tr><?php endif; ?>
    <?php foreach ($giftConfirmations as $gift): ?><tr>
      <td><strong><?= e($gift['guest_name']) ?></strong><small><?= e($gift['guest_phone'] ?: ($gift['sender_name'] ?: '-')) ?></small></td>
      <td><strong><?= e(strtoupper((string)$gift['confirmation_type'])) ?></strong><small><?= e($gift['bank_name'] ?: '-') ?><?= $gift['account_number'] ? ' - ' . e($gift['account_number']) : '' ?></small></td>
      <td><?php if ($gift['amount']): ?><strong><?= e(format_rupiah($gift['amount'])) ?></strong><?php endif; ?><small><?= e($gift['gift_description'] ?: ($gift['notes'] ?: '-')) ?></small></td>
      <td><?php if ($gift['proof_url']): ?><a class="btn btn-small btn-outline" target="_blank" rel="noopener" href="<?= e($gift['proof_url']) ?>">Buka Bukti</a><?php else: ?>-<?php endif; ?></td>
      <td><span class="attendance-pill gift-status-<?= e($gift['status']) ?>"><?= e(gift_confirmation_status_label((string)$gift['status'])) ?></span></td>
      <td><form method="post" class="gift-status-form"><?= app_csrf_field() ?><input type="hidden" name="action" value="gift_status"><input type="hidden" name="confirmation_id" value="<?= e($gift['id']) ?>"><select name="status"><option value="pending" <?= $gift['status']==='pending'?'selected':'' ?>>Menunggu</option><option value="verified" <?= $gift['status']==='verified'?'selected':'' ?>>Terverifikasi</option><option value="rejected" <?= $gift['status']==='rejected'?'selected':'' ?>>Ditolak</option></select><button class="btn btn-small btn-primary" type="submit">Simpan</button></form><form method="post" onsubmit="return confirm('Hapus konfirmasi hadiah ini?')"><?= app_csrf_field() ?><input type="hidden" name="action" value="delete_gift_confirmation"><input type="hidden" name="confirmation_id" value="<?= e($gift['id']) ?>"><button class="btn btn-small btn-danger" type="submit">Hapus</button></form></td>
    </tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<section class="panel">
  <div class="panel-head"><div><h2>Moderasi Ucapan</h2><p>Sembunyikan ucapan yang tidak pantas tanpa menghapus datanya.</p></div><span class="badge"><?= e(count($comments)) ?> ucapan</span></div>
  <div class="comment-moderation-grid">
    <?php if (!$comments): ?><p class="empty">Belum ada ucapan.</p><?php endif; ?>
    <?php foreach ($comments as $c): ?><article class="comment-moderation-card <?= $c['is_visible']?'':'is-hidden-comment' ?>">
      <header><div><strong><?= e($c['guest_name']) ?></strong><small><?= e($c['guest_group'] ?: 'Tamu umum') ?> • <?= e($c['created_at']) ?></small></div><span class="badge"><?= $c['is_visible']?'Tampil':'Disembunyikan' ?></span></header>
      <p><?= nl2br(e($c['comment'])) ?></p>
      <footer>
        <form method="post"><?= app_csrf_field() ?><input type="hidden" name="action" value="comment_visibility"><input type="hidden" name="comment_id" value="<?= e($c['id']) ?>"><input type="hidden" name="is_visible" value="<?= $c['is_visible']?'0':'1' ?>"><button class="btn btn-small btn-outline" type="submit"><?= $c['is_visible']?'Sembunyikan':'Tampilkan' ?></button></form>
        <form method="post" onsubmit="return confirm('Hapus ucapan ini permanen?')"><?= app_csrf_field() ?><input type="hidden" name="action" value="delete_comment"><input type="hidden" name="comment_id" value="<?= e($c['id']) ?>"><button class="btn btn-small btn-danger" type="submit">Hapus</button></form>
      </footer>
    </article><?php endforeach; ?>
  </div>
</section>
<?php dashboard_footer(); ?>
