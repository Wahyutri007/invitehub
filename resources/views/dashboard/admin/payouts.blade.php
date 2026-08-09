<?php
dashboard_header('Pencairan & Payout');
?>
<?php if (!$schemaReady): ?>
  <div class="alert alert-warning"><strong>Modul pencairan belum aktif.</strong> Jalankan <a href="<?= e(base_url('dashboard/admin/upgrades.php')) ?>">Upgrade Sistem</a> untuk migrasi <em>v6.8-payout-disbursement</em>.</div>
<?php endif; ?>

<section class="stat-grid">
  <article><span>Menunggu Review</span><strong><?= e($stats['pending_review']) ?></strong><p>Pengajuan belum diproses admin.</p></article>
  <article><span>Sedang Diproses</span><strong><?= e($stats['processing']) ?></strong><p>Sudah dikirim ke Iris.</p></article>
  <article><span>Saldo Ditahan</span><strong><?= e(format_rupiah($stats['held'])) ?></strong><p>Terkunci oleh pengajuan berjalan.</p></article>
  <article><span>Saldo Iris</span><strong><?= $irisBalance === null ? '—' : e(format_rupiah($irisBalance)) ?></strong><p><?= $irisBalanceError !== '' ? e($irisBalanceError) : 'Sumber dana disbursement.' ?></p></article>
</section>

<section class="panel">
  <div class="panel-head">
    <div>
      <p class="eyebrow">Disbursement v<?= e(APP_VERSION) ?></p>
      <h2>Konfigurasi Midtrans Iris</h2>
      <p>Iris adalah produk payout Midtrans dan harus diaktifkan terpisah oleh Midtrans. Creator Key membuat payout, Approver Key menyetujuinya — keduanya disimpan terenkripsi.</p>
    </div>
    <span class="badge <?= !empty($settings['iris_configured']) ? 'badge-active' : 'badge-draft' ?>"><?= !empty($settings['iris_configured']) ? 'Configured' : 'Belum Lengkap' ?></span>
  </div>

  <?php if (iris_key_is_snap_key((string)($settings['iris_creator_key'] ?? '')) || iris_key_is_snap_key((string)($settings['iris_approver_key'] ?? ''))): ?>
    <div class="alert alert-danger">
      <strong>Key yang tersimpan adalah Snap Key Midtrans, bukan Iris API Key.</strong>
      Key <code>SB-Mid-client-…</code> dan <code>SB-Mid-server-…</code> berasal dari Midtrans Dashboard → Settings → Access Keys dan hanya berlaku untuk <em>pembayaran masuk</em> (isikan di <a href="<?= e(base_url('dashboard/admin/billing.php')) ?>">Billing &amp; Pembayaran</a>).
      Iris memakai kredensial terpisah dari <strong>Iris Portal</strong>, dan produk Iris harus diaktifkan lebih dulu oleh Midtrans. Selama itu belum ada, set Status Iris ke <em>Nonaktif</em> agar pencairan diproses sebagai transfer manual.
    </div>
  <?php endif; ?>

  <form method="post" class="package-form">
    <?= app_csrf_field() ?><input type="hidden" name="action" value="save_settings">
    <div class="package-form-grid package-form-grid-3">
      <label>Pengajuan User
        <select name="requests_enabled"><option value="1" <?= !empty($settings['requests_enabled']) ? 'selected' : '' ?>>Dibuka</option><option value="0" <?= empty($settings['requests_enabled']) ? 'selected' : '' ?>>Ditutup</option></select>
      </label>
      <label>Status Iris
        <select name="iris_enabled"><option value="0" <?= empty($settings['iris_enabled']) ? 'selected' : '' ?>>Nonaktif (transfer manual)</option><option value="1" <?= !empty($settings['iris_enabled']) ? 'selected' : '' ?>>Aktif</option></select>
      </label>
      <label>Environment
        <select name="iris_environment"><option value="sandbox" <?= $settings['iris_environment'] === 'sandbox' ? 'selected' : '' ?>>Sandbox</option><option value="production" <?= $settings['iris_environment'] === 'production' ? 'selected' : '' ?>>Production</option></select>
      </label>
      <label>Creator API Key
        <input type="password" name="iris_creator_key" value="" autocomplete="new-password" placeholder="<?= !empty($settings['iris_creator_key']) ? 'Tersimpan — kosongkan jika tidak diubah' : 'Masukkan Creator API Key' ?>">
        <small><?= !empty($settings['iris_creator_key']) ? 'Tersimpan terenkripsi.' : 'Belum tersimpan.' ?></small>
      </label>
      <label>Approver API Key
        <input type="password" name="iris_approver_key" value="" autocomplete="new-password" placeholder="<?= !empty($settings['iris_approver_key']) ? 'Tersimpan — kosongkan jika tidak diubah' : 'Masukkan Approver API Key' ?>">
        <small><?= !empty($settings['iris_approver_key']) ? 'Tersimpan terenkripsi.' : 'Tanpa key ini, approval dilakukan di portal Iris.' ?></small>
      </label>
      <label>Token Notifikasi (opsional)
        <input type="password" name="iris_notification_secret" value="" autocomplete="new-password" placeholder="<?= !empty($settings['iris_notification_secret']) ? 'Tersimpan — kosongkan jika tidak diubah' : 'Nilai bebas, dipakai sebagai ?token=' ?>">
        <small>Bila diisi, webhook wajib menyertakan token ini.</small>
      </label>
      <label>Minimal Pencairan (Rp)<input type="number" name="min_amount" min="0" step="1000" value="<?= e((int)$settings['min_amount']) ?>"></label>
      <label>Maksimal per Pengajuan (Rp)<input type="number" name="max_amount" min="0" step="1000" value="<?= e((int)$settings['max_amount']) ?>"><small>0 = tanpa batas.</small></label>
      <label>Limit Harian per User (Rp)<input type="number" name="daily_limit_amount" min="0" step="1000" value="<?= e((int)$settings['daily_limit_amount']) ?>"><small>0 = tanpa batas.</small></label>
      <label>Biaya Admin (Rp)<input type="number" name="admin_fee" min="0" step="500" value="<?= e((int)$settings['admin_fee']) ?>"></label>
      <label>Approval Otomatis
        <select name="auto_approve"><option value="0" <?= empty($settings['auto_approve']) ? 'selected' : '' ?>>Tidak</option><option value="1" <?= !empty($settings['auto_approve']) ? 'selected' : '' ?>>Ya</option></select>
        <small>Catatan: approval tetap dilakukan admin dari halaman ini.</small>
      </label>
    </div>
    <label>Petunjuk untuk User<textarea name="request_instructions" rows="3"><?= e($settings['request_instructions'] ?? '') ?></textarea></label>
    <div class="form-actions"><button class="btn btn-primary" type="submit" <?= $schemaReady ? '' : 'disabled' ?>>Simpan Konfigurasi Payout</button></div>
  </form>

  <div class="gateway-webhook-box">
    <div><small>Payout Notification URL</small><code><?= e(base_url('api/iris-notification.php')) ?></code></div>
    <p>Pasang URL ini pada Iris Portal → Settings → Notification. Webhook hanya dipakai sebagai pemicu; status final selalu diambil ulang langsung dari Iris sebelum saldo berubah.</p>
  </div>

  <div class="gateway-test-row">
    <form method="post">
      <?= app_csrf_field() ?><input type="hidden" name="action" value="test_iris">
      <button class="btn btn-outline" type="submit" <?= empty($settings['iris_creator_key']) ? 'disabled' : '' ?>>Test Koneksi Iris</button>
    </form>
    <div>
      <small>Test terakhir</small>
      <strong><?= !empty($settings['last_test_at']) ? e(date('d M Y H:i', strtotime((string)$settings['last_test_at']))) : 'Belum pernah' ?></strong>
      <?php if (!empty($settings['last_test_status'])): ?><span class="badge <?= $settings['last_test_status'] === 'success' ? 'badge-active' : 'badge-archived' ?>"><?= e($settings['last_test_status']) ?></span><?php endif; ?>
      <?php if (!empty($settings['last_test_message'])): ?><p><?= e($settings['last_test_message']) ?></p><?php endif; ?>
    </div>
  </div>
</section>

<section class="panel">
  <div class="panel-head billing-filter-head">
    <div><h2>Pengajuan Pencairan</h2><p>Menyetujui pengajuan akan membuat payout di Iris dan mengirim approval bila Approver Key tersedia.</p></div>
    <div class="billing-status-filters">
      <?php foreach ($allowedStatus as $filter): ?>
        <a class="btn btn-small <?= $status === $filter ? 'btn-primary' : 'btn-outline' ?>" href="<?= e(base_url('dashboard/admin/payouts.php?status=' . $filter)) ?>"><?= e($filter === 'all' ? 'Semua' : payout_status_label($filter)) ?></a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="table-wrap"><table><thead><tr>
    <th>Kode</th><th>User</th><th>Tujuan</th><th>Nominal</th><th>Status</th><th>Aksi</th>
  </tr></thead><tbody>
    <?php if (!$requests): ?><tr><td colspan="6" class="empty">Belum ada pengajuan pencairan.</td></tr><?php endif; ?>
    <?php foreach ($requests as $payout): ?>
      <tr id="request-<?= e($payout['id']) ?>">
        <td>
          <strong><?= e($payout['reference_code']) ?></strong>
          <br><small><?= e(date('d M Y H:i', strtotime((string)$payout['created_at']))) ?></small>
          <?php if (!empty($payout['iris_reference_no'])): ?><br><small>Iris: <?= e($payout['iris_reference_no']) ?> (<?= e($payout['iris_status'] ?? '-') ?>)</small><?php endif; ?>
        </td>
        <td><?= e($payout['user_name']) ?><br><small><?= e($payout['user_email']) ?></small></td>
        <td><?= e(strtoupper((string)$payout['bank_code'])) ?> <?= e($payout['account_number']) ?><br><small><?= e($payout['account_name']) ?></small></td>
        <td><?= e(format_rupiah($payout['amount'])) ?><br><small>Fee <?= e(format_rupiah($payout['admin_fee'])) ?> • Kirim <?= e(format_rupiah($payout['net_amount'])) ?></small></td>
        <td>
          <span class="badge <?= e(payout_status_class((string)$payout['status'])) ?>"><?= e(payout_status_label((string)$payout['status'])) ?></span>
          <?php if (!empty($payout['user_note'])): ?><br><small>User: <?= e($payout['user_note']) ?></small><?php endif; ?>
          <?php if (!empty($payout['admin_note'])): ?><br><small>Admin: <?= e($payout['admin_note']) ?></small><?php endif; ?>
        </td>
        <td class="actions">
          <?php if ((string)$payout['status'] === 'pending_review'): ?>
            <form method="post" class="row-form" onsubmit="return confirm('Setujui dan kirim pencairan <?= e($payout['reference_code']) ?>?');">
              <?= app_csrf_field() ?><input type="hidden" name="action" value="approve_request"><input type="hidden" name="request_id" value="<?= e($payout['id']) ?>">
              <input type="text" name="otp" placeholder="OTP Iris (bila diminta)" autocomplete="off">
              <input type="text" name="admin_note" placeholder="Catatan" maxlength="200">
              <button class="btn btn-small btn-primary" type="submit">Setujui &amp; Kirim</button>
            </form>
          <?php endif; ?>
          <?php if (!payout_status_is_final((string)$payout['status'])): ?>
            <form method="post" class="row-form" onsubmit="return confirm('Tolak pengajuan ini dan kembalikan saldo?');">
              <?= app_csrf_field() ?><input type="hidden" name="action" value="reject_request"><input type="hidden" name="request_id" value="<?= e($payout['id']) ?>">
              <input type="text" name="admin_note" placeholder="Alasan penolakan" maxlength="200" required>
              <button class="btn btn-small btn-outline" type="submit">Tolak</button>
            </form>
          <?php endif; ?>
          <?php if (!empty($payout['iris_reference_no'])): ?>
            <form method="post" class="inline-form"><?= app_csrf_field() ?><input type="hidden" name="action" value="sync_request"><input type="hidden" name="request_id" value="<?= e($payout['id']) ?>"><button class="btn btn-small btn-outline" type="submit">Sinkronkan Status</button></form>
          <?php elseif ((string)$payout['status'] === 'approved'): ?>
            <form method="post" class="row-form" onsubmit="return confirm('Tandai pengajuan ini sudah ditransfer manual?');">
              <?= app_csrf_field() ?><input type="hidden" name="action" value="mark_paid"><input type="hidden" name="request_id" value="<?= e($payout['id']) ?>">
              <input type="text" name="admin_note" placeholder="Bukti / catatan transfer" maxlength="200">
              <button class="btn btn-small btn-outline" type="submit">Tandai Selesai</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody></table></div>
</section>

<section class="panel">
  <div class="panel-head"><div><h2>Penyesuaian Saldo</h2><p>Sumber saldo user. Setiap penyesuaian tercatat di buku besar dan audit log.</p></div></div>
  <form method="post" class="package-form">
    <?= app_csrf_field() ?><input type="hidden" name="action" value="adjust_balance">
    <div class="package-form-grid package-form-grid-4">
      <label>User
        <select name="user_id" required>
          <?php foreach ($users as $row): ?>
            <option value="<?= e($row['id']) ?>"><?= e($row['name'] . ' • ' . $row['email'] . ' • ' . format_rupiah($row['available_amount'])) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Arah
        <select name="direction"><option value="credit">Tambah Saldo</option><option value="debit">Kurangi Saldo</option></select>
      </label>
      <label>Nominal (Rp)<input type="number" name="amount" min="1" step="1000" required></label>
      <label>Catatan<input type="text" name="note" maxlength="200" required></label>
    </div>
    <div class="form-actions"><button class="btn btn-primary" type="submit" <?= $schemaReady ? '' : 'disabled' ?>>Simpan Penyesuaian</button></div>
  </form>
</section>

<section class="panel">
  <div class="panel-head"><div><h2>Rekening Terdaftar</h2><p>Blokir rekening yang mencurigakan agar tidak bisa dipakai mengajukan pencairan.</p></div></div>
  <div class="table-wrap"><table><thead><tr>
    <th>User</th><th>Bank</th><th>Rekening</th><th>Status</th><th>Aksi</th>
  </tr></thead><tbody>
    <?php if (!$accounts): ?><tr><td colspan="5" class="empty">Belum ada rekening terdaftar.</td></tr><?php endif; ?>
    <?php foreach ($accounts as $account): ?>
      <tr>
        <td><?= e($account['user_name']) ?><br><small><?= e($account['user_email']) ?></small></td>
        <td><?= e(strtoupper((string)$account['bank_code'])) ?></td>
        <td><?= e($account['account_number']) ?><br><small><?= e($account['account_name']) ?></small></td>
        <td><span class="badge <?= $account['status'] === 'verified' ? 'badge-active' : ($account['status'] === 'blocked' ? 'badge-archived' : 'badge-draft') ?>"><?= e($account['status']) ?></span></td>
        <td class="actions">
          <form method="post" class="inline-form"><?= app_csrf_field() ?><input type="hidden" name="action" value="toggle_account_block"><input type="hidden" name="account_id" value="<?= e($account['id']) ?>"><button class="btn btn-small btn-outline" type="submit"><?= $account['status'] === 'blocked' ? 'Buka Blokir' : 'Blokir' ?></button></form>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody></table></div>
</section>

<section class="panel">
  <div class="panel-head"><div><h2>Log Webhook Payout</h2><p>30 event Iris terakhir beserta hasil pemrosesannya.</p></div></div>
  <div class="table-wrap"><table><thead><tr>
    <th>Waktu</th><th>Reference</th><th>Status Iris</th><th>Sumber</th><th>Hasil</th>
  </tr></thead><tbody>
    <?php if (!$events): ?><tr><td colspan="5" class="empty">Belum ada event payout.</td></tr><?php endif; ?>
    <?php foreach ($events as $event): ?>
      <tr>
        <td><?= e(date('d M Y H:i', strtotime((string)$event['created_at']))) ?></td>
        <td><?= e($event['reference_code'] ?? '-') ?><br><small><?= e($event['iris_reference_no'] ?? '-') ?></small></td>
        <td><?= e($event['iris_status'] ?? '-') ?></td>
        <td><?= e($event['source']) ?></td>
        <td><span class="badge <?= (int)$event['processed'] === 1 ? 'badge-active' : 'badge-draft' ?>"><?= (int)$event['processed'] === 1 ? 'Diproses' : 'Tertunda' ?></span><?php if (!empty($event['process_message'])): ?><br><small><?= e($event['process_message']) ?></small><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody></table></div>
</section>
<?php dashboard_footer(); ?>
