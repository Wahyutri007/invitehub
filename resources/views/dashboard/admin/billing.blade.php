<?php
dashboard_header('Billing & Pembayaran');
?>
<section class="stat-grid billing-admin-stats">
  <article><span>Menunggu Bayar</span><strong><?= e($stats['pending_payment']) ?></strong><p>Invoice belum dibayar.</p></article>
  <article><span>Perlu Verifikasi</span><strong><?= e($stats['waiting_verification']) ?></strong><p>Bukti menunggu pemeriksaan.</p></article>
  <article><span>Invoice Lunas</span><strong><?= e($stats['paid']) ?></strong><p>Paket sudah diaktifkan.</p></article>
  <article><span>Total Pendapatan</span><strong><?= e(format_rupiah($revenue)) ?></strong><p>Akumulasi invoice berstatus lunas.</p></article>
</section>

<section class="panel">
  <div class="panel-head"><div><h2>Pengaturan Pembayaran Manual</h2><p>Atur rekening atau e-wallet yang ditampilkan pada invoice user.</p></div></div>
  <form method="post" class="billing-settings-form">
    <?= app_csrf_field() ?><input type="hidden" name="action" value="save_manual_settings">
    <div class="package-form-grid package-form-grid-3">
      <label>Nama Bank<input type="text" name="bank_name" value="<?= e($settings['bank_name'] ?? '') ?>" placeholder="Contoh: BCA"></label>
      <label>Nomor Rekening<input type="text" name="account_number" value="<?= e($settings['account_number'] ?? '') ?>"></label>
      <label>Nama Pemilik Rekening<input type="text" name="account_name" value="<?= e($settings['account_name'] ?? '') ?>"></label>
      <label>Nama E-Wallet<input type="text" name="ewallet_name" value="<?= e($settings['ewallet_name'] ?? '') ?>" placeholder="Contoh: DANA"></label>
      <label>Nomor E-Wallet<input type="text" name="ewallet_number" value="<?= e($settings['ewallet_number'] ?? '') ?>"></label>
      <label>Masa Berlaku Invoice (Jam)<input type="number" name="order_expiry_hours" value="<?= e($settings['order_expiry_hours'] ?? 24) ?>" min="1" max="168"></label>
    </div>
    <label>Petunjuk Pembayaran<textarea name="payment_instructions" rows="4"><?= e($settings['payment_instructions'] ?? '') ?></textarea></label>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Simpan Pengaturan Pembayaran</button></div>
  </form>
</section>

<section class="panel gateway-admin-panel">
  <div class="panel-head">
    <div>
      <p class="eyebrow">Payment Gateway v<?= e(APP_VERSION) ?></p>
      <h2>Midtrans Configuration</h2>
      <p>Aktifkan pembayaran online tanpa menghilangkan opsi transfer manual. Server Key disimpan dalam bentuk terenkripsi.</p>
    </div>
    <span class="badge <?= !empty($settings['midtrans_configured']) ? 'badge-active' : 'badge-draft' ?>"><?= !empty($settings['midtrans_configured']) ? 'Configured' : 'Belum Lengkap' ?></span>
  </div>

  <form method="post" class="gateway-settings-form">
    <?= app_csrf_field() ?><input type="hidden" name="action" value="save_gateway_settings">

    <div class="gateway-config-grid">
      <label>Mode Pembayaran
        <select name="payment_mode">
          <option value="manual" <?= ($settings['payment_mode'] ?? 'manual') === 'manual' ? 'selected' : '' ?>>Manual saja</option>
          <option value="midtrans" <?= ($settings['payment_mode'] ?? '') === 'midtrans' ? 'selected' : '' ?>>Midtrans saja</option>
          <option value="hybrid" <?= ($settings['payment_mode'] ?? '') === 'hybrid' ? 'selected' : '' ?>>Hybrid: Midtrans + Manual</option>
        </select>
      </label>
      <label>Status Midtrans
        <select name="midtrans_enabled"><option value="0" <?= empty($settings['midtrans_enabled']) ? 'selected' : '' ?>>Nonaktif</option><option value="1" <?= !empty($settings['midtrans_enabled']) ? 'selected' : '' ?>>Aktif</option></select>
      </label>
      <label>Environment
        <select name="midtrans_environment"><option value="sandbox" <?= ($settings['midtrans_environment'] ?? 'sandbox') === 'sandbox' ? 'selected' : '' ?>>Sandbox</option><option value="production" <?= ($settings['midtrans_environment'] ?? '') === 'production' ? 'selected' : '' ?>>Production</option></select>
      </label>
      <label>Merchant ID<input type="text" name="midtrans_merchant_id" value="<?= e($settings['midtrans_merchant_id'] ?? '') ?>" autocomplete="off"></label>
      <label>Client Key<input type="text" name="midtrans_client_key" value="<?= e($settings['midtrans_client_key'] ?? '') ?>" autocomplete="off"></label>
      <label>Server Key
        <input type="password" name="midtrans_server_key" value="" autocomplete="new-password" placeholder="<?= !empty($settings['midtrans_server_key']) ? 'Tersimpan — kosongkan jika tidak diubah' : 'Masukkan Server Key' ?>">
        <small><?= !empty($settings['midtrans_server_key']) ? 'Server Key sudah tersimpan secara terenkripsi.' : 'Server Key belum tersimpan.' ?></small>
      </label>
    </div>
    <div class="gateway-webhook-box">
      <div><small>Payment Notification URL</small><code><?= e(base_url('api/midtrans-notification.php')) ?></code></div>
      <p>Pasang URL ini pada dashboard Midtrans. Gunakan HTTPS saat sudah berada di hosting produksi.</p>
    </div>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Simpan Payment Gateway</button></div>
  </form>

  <div class="gateway-test-row">
    <form method="post">
      <?= app_csrf_field() ?><input type="hidden" name="action" value="test_midtrans">
      <button class="btn btn-outline" type="submit" <?= empty($settings['midtrans_server_key']) ? 'disabled' : '' ?>>Test Koneksi Midtrans</button>
    </form>
    <div>
      <small>Test terakhir</small>
      <strong><?= !empty($settings['midtrans_last_test_at']) ? e(date('d M Y H:i', strtotime((string)$settings['midtrans_last_test_at']))) : 'Belum pernah' ?></strong>
      <?php if (!empty($settings['midtrans_last_test_status'])): ?><span class="badge <?= $settings['midtrans_last_test_status'] === 'success' ? 'badge-active' : 'badge-archived' ?>"><?= e($settings['midtrans_last_test_status']) ?></span><?php endif; ?>
      <?php if (!empty($settings['midtrans_last_test_message'])): ?><p><?= e($settings['midtrans_last_test_message']) ?></p><?php endif; ?>
    </div>
  </div>
</section>

<section class="panel">
  <div class="panel-head billing-filter-head">
    <div><h2>Daftar Invoice</h2><p>Verifikasi bukti pembayaran dan aktifkan paket user.</p></div>
    <div class="billing-status-filters">
      <?php foreach ($allowedStatus as $filter): ?>
        <a class="btn btn-small <?= $status === $filter ? 'btn-primary' : 'btn-outline' ?>" href="<?= e(base_url('dashboard/admin/billing.php?status=' . $filter)) ?>"><?= e($filter === 'all' ? 'Semua' : billing_status_label($filter)) ?></a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="billing-admin-list">
    <?php if (!$orders): ?><div class="empty">Belum ada invoice pada filter ini.</div><?php endif; ?>
    <?php foreach ($orders as $order): ?>
      <article class="billing-admin-order" id="invoice-<?= e($order['id']) ?>">
        <div class="billing-admin-order-head">
          <div>
            <p class="eyebrow"><?= e($order['invoice_number']) ?></p>
            <h3><?= e($order['user_name']) ?> — <?= e($order['package_name']) ?></h3>
            <p><?= e($order['user_email']) ?> · dibuat <?= e(date('d M Y H:i', strtotime((string)$order['created_at']))) ?></p>
          </div>
          <div class="billing-admin-order-total"><strong><?= e(format_rupiah($order['total_amount'])) ?></strong><span class="badge <?= e(billing_status_class((string)$order['status'])) ?>"><?= e(billing_status_label((string)$order['status'])) ?></span></div>
        </div>

        <div class="billing-admin-order-grid">
          <div>
            <h4>Detail Invoice</h4>
            <dl><dt>Harga normal</dt><dd><?= e(format_rupiah($order['normal_price'])) ?></dd><dt>Diskon</dt><dd><?= e(format_rupiah($order['discount_amount'])) ?></dd><dt>Model masa aktif</dt><dd><?= e(package_duration_label($order)) ?></dd><?php if (($order['duration_type'] ?? '') === 'wedding_date'): ?><dt>Target acara</dt><dd><?= !empty($order['target_wedding_date']) ? e(date('d M Y', strtotime((string)$order['target_wedding_date']))) : '-' ?></dd><?php endif; ?><dt>Batas pembayaran</dt><dd><?= $order['expires_at'] ? e(date('d M Y H:i', strtotime((string)$order['expires_at']))) : '-' ?></dd><?php if (!empty($order['subscription_expires_at'])): ?><dt>Paket berakhir</dt><dd><?= e(date('d M Y H:i', strtotime((string)$order['subscription_expires_at']))) ?></dd><?php endif; ?></dl>
          </div>
          <div>
            <h4>Payment Gateway</h4>
            <dl>
              <dt>Provider</dt><dd><?= e(($order['payment_provider'] ?? 'manual') === 'midtrans' ? 'Midtrans' : 'Manual') ?></dd>
              <dt>Status Gateway</dt><dd><?= e($order['gateway_status'] ?: '-') ?></dd>
              <dt>Metode</dt><dd><?= e($order['payment_method'] ?: '-') ?></dd>
              <dt>Transaction ID</dt><dd class="gateway-break-word"><?= e($order['gateway_transaction_id'] ?: '-') ?></dd>
            </dl>
            <?php if (($order['payment_provider'] ?? '') === 'midtrans'): ?>
              <form method="post" class="gateway-admin-sync">
                <?= app_csrf_field() ?><input type="hidden" name="action" value="sync_gateway"><input type="hidden" name="order_id" value="<?= e($order['id']) ?>">
                <button class="btn btn-small btn-outline" type="submit">Sinkronkan Midtrans</button>
              </form>
            <?php endif; ?>
          </div>
          <div>
            <h4>Bukti Pembayaran</h4>
            <?php if (!empty($order['proof_path'])): ?>
              <a class="billing-proof-link" target="_blank" rel="noopener" href="<?= e(base_url('dashboard/admin/payment-proof.php?id=' . $order['id'])) ?>"><img src="<?= e(base_url('dashboard/admin/payment-proof.php?id=' . $order['id'])) ?>" alt="Bukti pembayaran"><span>Lihat ukuran penuh</span></a>
            <?php else: ?><p class="empty">Belum ada bukti pembayaran.</p><?php endif; ?>
          </div>
          <div>
            <h4>Catatan</h4>
            <p><strong>User:</strong><br><?= nl2br(e($order['user_note'] ?: '-')) ?></p>
            <p><strong>Admin:</strong><br><?= nl2br(e($order['admin_note'] ?: '-')) ?></p>
          </div>
        </div>

        <?php if (in_array($order['status'], ['waiting_verification','pending_payment','rejected'], true)): ?>
          <div class="billing-admin-actions">
            <form method="post" class="billing-action-form" onsubmit="return confirm('Setujui pembayaran dan aktifkan paket user?')">
              <?= app_csrf_field() ?><input type="hidden" name="action" value="approve"><input type="hidden" name="order_id" value="<?= e($order['id']) ?>">
              <label>Catatan persetujuan<textarea name="admin_note" rows="2" placeholder="Opsional"></textarea></label>
              <button class="btn btn-primary" type="submit">Setujui & Aktifkan Paket</button>
            </form>
            <form method="post" class="billing-action-form" onsubmit="return confirm('Tolak bukti pembayaran ini?')">
              <?= app_csrf_field() ?><input type="hidden" name="action" value="reject"><input type="hidden" name="order_id" value="<?= e($order['id']) ?>">
              <label>Alasan penolakan<textarea name="admin_note" rows="2" required placeholder="Contoh: Nominal transfer tidak sesuai."></textarea></label>
              <button class="btn btn-outline" type="submit">Tolak Pembayaran</button>
            </form>
          </div>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="panel gateway-event-panel">
  <div class="panel-head">
    <div><h2>Gateway Event Log</h2><p>Audit 30 notification dan sinkronisasi Midtrans terbaru. Payload lengkap tetap disimpan di database, tetapi tidak ditampilkan untuk menjaga data sensitif.</p></div>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Waktu</th><th>Invoice</th><th>Status</th><th>Transaction ID</th><th>Signature</th><th>Proses</th></tr></thead>
      <tbody>
        <?php if (!$gatewayEvents): ?><tr><td colspan="6" class="empty">Belum ada event payment gateway.</td></tr><?php endif; ?>
        <?php foreach ($gatewayEvents as $event): ?>
          <tr>
            <td><?= e(date('d M Y H:i:s', strtotime((string)$event['created_at']))) ?></td>
            <td><strong><?= e($event['invoice_number'] ?: $event['gateway_order_id'] ?: '-') ?></strong></td>
            <td><?= e($event['transaction_status'] ?: '-') ?></td>
            <td class="gateway-break-word"><?= e($event['transaction_id'] ?: '-') ?></td>
            <td><span class="badge <?= (int)$event['signature_valid'] === 1 ? 'badge-active' : 'badge-archived' ?>"><?= (int)$event['signature_valid'] === 1 ? 'Valid' : 'Tidak/Manual' ?></span></td>
            <td><span class="badge <?= (int)$event['processed'] === 1 ? 'badge-active' : 'badge-draft' ?>"><?= (int)$event['processed'] === 1 ? 'Processed' : 'Pending' ?></span><br><small><?= e($event['process_message'] ?: '') ?></small></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php dashboard_footer(); ?>
