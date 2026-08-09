<?php
dashboard_header('Paket & Billing');
?>
<section class="billing-current-card">
  <div>
    <p class="eyebrow">Paket Aktif</p>
    <h2><?= e($user['package_name'] ?? 'Free') ?></h2>
    <p><?= !empty($user['package_expires_at']) ? 'Aktif sampai ' . e(date('d M Y H:i', strtotime((string)$user['package_expires_at']))) : e(package_duration_label($user)) ?></p>
  </div>
  <div class="billing-current-meta">
    <span><small>Undangan</small><strong><?= ((int)$user['max_weddings'] < 0) ? 'Unlimited' : e($user['max_weddings']) ?></strong></span>
    <span><small>Galeri</small><strong><?= e($user['max_gallery']) ?></strong></span>
    <span><small>Storage</small><strong><?= e($user['max_storage_mb']) ?> MB</strong></span>
  </div>
</section>

<?php if ($activeInvoice): ?>
<section class="panel billing-invoice-focus">
  <div class="panel-head">
    <div>
      <p class="eyebrow">Invoice <?= e($activeInvoice['invoice_number']) ?></p>
      <h2><?= e($activeInvoice['package_name']) ?></h2>
      <p>Dibuat <?= e(date('d M Y H:i', strtotime((string)$activeInvoice['created_at']))) ?></p>
    </div>
    <span class="badge <?= e(billing_status_class((string)$activeInvoice['status'])) ?>"><?= e(billing_status_label((string)$activeInvoice['status'])) ?></span>
  </div>
  <div class="billing-invoice-grid">
    <article class="billing-total-card">
      <?php if ((int)$activeInvoice['discount_amount'] > 0): ?><del><?= e(format_rupiah($activeInvoice['normal_price'])) ?></del><?php endif; ?>
      <strong><?= e(format_rupiah($activeInvoice['total_amount'])) ?></strong>
      <small><?= e(package_duration_label($activeInvoice)) ?></small>
      <?php if (($activeInvoice['duration_type'] ?? '') === 'wedding_date' && !empty($activeInvoice['target_wedding_date'])): ?><small>Acara <?= e(date('d M Y', strtotime((string)$activeInvoice['target_wedding_date']))) ?></small><?php endif; ?>
      <?php if ($activeInvoice['status'] === 'pending_payment'): ?><p>Bayar sebelum <?= e(date('d M Y H:i', strtotime((string)$activeInvoice['expires_at']))) ?></p><?php endif; ?>
    </article>
    <article class="billing-payment-destination">
      <h3>Metode Pembayaran</h3>
      <?php if (payment_mode_allows_midtrans($settings)): ?>
        <div class="gateway-method-card">
          <span class="gateway-method-icon">⚡</span>
          <div><strong>Bayar Online</strong><small>QRIS, virtual account, e-wallet, dan metode lain yang tersedia di akun Midtrans.</small></div>
          <span class="badge badge-active"><?= e(strtoupper((string)$settings['midtrans_environment'])) ?></span>
        </div>
      <?php endif; ?>
      <?php if (payment_mode_allows_manual($settings)): ?>
        <div class="gateway-method-card">
          <span class="gateway-method-icon">🏦</span>
          <div><strong>Transfer Manual</strong><small>Transfer lalu upload bukti pembayaran untuk diverifikasi admin.</small></div>
        </div>
        <?php if (!empty($settings['bank_name'])): ?><p><strong><?= e($settings['bank_name']) ?></strong><br><span><?= e($settings['account_number']) ?></span><br><small>a.n. <?= e($settings['account_name']) ?></small></p><?php endif; ?>
        <?php if (!empty($settings['ewallet_name'])): ?><p><strong><?= e($settings['ewallet_name']) ?></strong><br><span><?= e($settings['ewallet_number']) ?></span></p><?php endif; ?>
        <?php if (empty($settings['bank_name']) && empty($settings['ewallet_name'])): ?><p class="empty">Admin belum mengatur rekening pembayaran manual.</p><?php endif; ?>
      <?php endif; ?>
    </article>
  </div>

  <?php if (!empty($activeInvoice['payment_provider']) && $activeInvoice['payment_provider'] === 'midtrans'): ?>
    <div class="gateway-status-strip">
      <div><small>Provider</small><strong>Midtrans</strong></div>
      <div><small>Status Gateway</small><strong><?= e($activeInvoice['gateway_status'] ?: 'belum dibuat') ?></strong></div>
      <div><small>Metode</small><strong><?= e($activeInvoice['payment_method'] ?: '-') ?></strong></div>
      <div><small>Terakhir Dicek</small><strong><?= !empty($activeInvoice['last_gateway_check_at']) ? e(date('d M Y H:i', strtotime((string)$activeInvoice['last_gateway_check_at']))) : '-' ?></strong></div>
    </div>
  <?php endif; ?>

  <?php if (payment_mode_allows_manual($settings)): ?>
    <div class="billing-instruction-box"><?= nl2br(e($settings['payment_instructions'] ?? '')) ?></div>
  <?php endif; ?>

  <?php if (in_array($activeInvoice['status'], ['pending_payment', 'rejected'], true)): ?>
    <div class="billing-payment-choice-grid">
      <?php if (payment_mode_allows_midtrans($settings)): ?>
        <article class="billing-payment-choice billing-payment-choice-online">
          <div><p class="eyebrow">Pembayaran Online</p><h3>Bayar otomatis via Midtrans</h3><p>Setelah pembayaran sukses dan notifikasi tervalidasi, paket akan aktif otomatis.</p></div>
          <form method="post">
            <?= app_csrf_field() ?><input type="hidden" name="action" value="pay_midtrans"><input type="hidden" name="order_id" value="<?= e($activeInvoice['id']) ?>">
            <button class="btn btn-primary full" type="submit"><?= !empty($activeInvoice['gateway_redirect_url']) ? 'Lanjutkan Pembayaran Online' : 'Bayar Online Sekarang' ?></button>
          </form>
          <?php if (($activeInvoice['payment_provider'] ?? '') === 'midtrans'): ?>
            <form method="post">
              <?= app_csrf_field() ?><input type="hidden" name="action" value="sync_midtrans"><input type="hidden" name="order_id" value="<?= e($activeInvoice['id']) ?>">
              <button class="btn btn-outline full" type="submit">Periksa Status Pembayaran</button>
            </form>
          <?php endif; ?>
        </article>
      <?php endif; ?>

      <?php if (payment_mode_allows_manual($settings)): ?>
        <article class="billing-payment-choice">
          <div><p class="eyebrow">Pembayaran Manual</p><h3>Upload bukti transfer</h3><p>Gunakan jalur ini jika pembayaran online tidak tersedia atau Anda memilih transfer langsung.</p></div>
          <form method="post" enctype="multipart/form-data" class="billing-proof-form">
            <?= app_csrf_field() ?><input type="hidden" name="action" value="upload_proof"><input type="hidden" name="order_id" value="<?= e($activeInvoice['id']) ?>">
            <label>Bukti Pembayaran<input type="file" name="payment_proof" accept="image/jpeg,image/png,image/webp" required><small>JPG, PNG, atau WebP. Maksimal 5 MB.</small></label>
            <label>Catatan untuk Admin<textarea name="user_note" rows="3" placeholder="Contoh: Transfer dari rekening atas nama Kasirun."><?= e($activeInvoice['user_note'] ?? '') ?></textarea></label>
            <div class="form-actions"><button class="btn btn-primary" type="submit">Kirim Bukti Pembayaran</button></div>
          </form>
        </article>
      <?php endif; ?>
    </div>
    <form method="post" class="inline-form billing-cancel-form" onsubmit="return confirm('Batalkan invoice ini?')">
      <?= app_csrf_field() ?><input type="hidden" name="action" value="cancel_order"><input type="hidden" name="order_id" value="<?= e($activeInvoice['id']) ?>">
      <button class="btn btn-outline" type="submit">Batalkan Invoice</button>
    </form>
  <?php elseif ($activeInvoice['status'] === 'waiting_verification'): ?>
    <div class="alert alert-success">Bukti sudah diterima. Admin akan memeriksa pembayaran Anda.</div>
  <?php elseif ($activeInvoice['status'] === 'paid'): ?>
    <div class="alert alert-success">Pembayaran telah disetujui dan paket Anda sudah diaktifkan. <?= !empty($activeInvoice['subscription_expires_at']) ? 'Aktif sampai ' . e(date('d M Y H:i', strtotime((string)$activeInvoice['subscription_expires_at']))) . '.' : 'Paket aktif lifetime.' ?></div>
  <?php endif; ?>
  <?php if (($activeInvoice['payment_provider'] ?? '') === 'midtrans' && !in_array($activeInvoice['status'], ['cancelled','expired'], true)): ?>
    <form method="post" class="inline-form gateway-sync-form">
      <?= app_csrf_field() ?><input type="hidden" name="action" value="sync_midtrans"><input type="hidden" name="order_id" value="<?= e($activeInvoice['id']) ?>">
      <button class="btn btn-small btn-outline" type="submit">Sinkronkan Status Midtrans</button>
    </form>
  <?php endif; ?>
  <?php if (!empty($activeInvoice['admin_note'])): ?><div class="billing-admin-note"><strong>Catatan Admin</strong><p><?= nl2br(e($activeInvoice['admin_note'])) ?></p></div><?php endif; ?>
</section>
<?php endif; ?>

<section class="panel">
  <div class="panel-head"><div><h2>Pilih Paket</h2><p>Harga promo dihitung langsung oleh server saat invoice dibuat.</p></div></div>
  <div class="billing-package-grid">
    <?php foreach ($packages as $package): ?>
      <?php $discount = package_discount_details($package); $isCurrent = (int)$package['id'] === (int)$user['package_id']; ?>
      <article class="billing-package-card <?= $isCurrent ? 'is-current' : '' ?> <?= $selectedPackageId === (int)$package['id'] ? 'is-selected' : '' ?>">
        <div class="billing-package-head"><div><h3><?= e($package['name']) ?></h3><p><?= e($package['description'] ?? '-') ?></p></div><?php if ($isCurrent): ?><span class="badge badge-active">Paket Aktif</span><?php endif; ?></div>
        <?php if ($discount['active']): ?><del><?= e(format_rupiah($discount['normal_price'])) ?></del><?php endif; ?>
        <strong class="billing-package-price"><?= $discount['final_price'] <= 0 ? 'Gratis' : e(format_rupiah($discount['final_price'])) ?></strong>
        <?php if ($discount['active']): ?><span class="billing-saving">Hemat <?= e(format_rupiah($discount['discount_amount'])) ?></span><?php endif; ?>
        <ul><li><?= ((int)$package['max_weddings'] < 0) ? 'Unlimited undangan' : e($package['max_weddings']) . ' undangan' ?></li><li><?= e($package['max_gallery']) ?> foto galeri</li><li><?= e($package['max_storage_mb']) ?> MB storage</li><li><?= e(package_duration_label($package)) ?></li></ul>
        <?php if ($isCurrent && normalize_duration_type($package['duration_type'] ?? '') === 'lifetime'): ?>
          <button class="btn btn-outline full" type="button" disabled>Lifetime Sudah Aktif</button>
        <?php elseif ((int)$discount['final_price'] <= 0): ?>
          <button class="btn btn-outline full" type="button" disabled>Hubungi Admin untuk Downgrade</button>
        <?php else: ?>
          <form method="post" class="billing-package-order-form">
            <?= app_csrf_field() ?><input type="hidden" name="action" value="create_order"><input type="hidden" name="package_id" value="<?= e($package['id']) ?>">
            <?php if (normalize_duration_type($package['duration_type'] ?? '') === 'wedding_date'): ?>
              <label class="billing-wedding-target">Aktif untuk undangan
                <select name="target_wedding_id" required>
                  <option value="">Pilih undangan & tanggal acara</option>
                  <?php foreach ($targetWeddings as $targetWedding): ?>
                    <option value="<?= e($targetWedding['id']) ?>" <?= empty($targetWedding['wedding_date']) ? 'disabled' : '' ?>><?= e($targetWedding['title']) ?><?= !empty($targetWedding['wedding_date']) ? ' — ' . e(date('d M Y', strtotime((string)$targetWedding['wedding_date']))) : ' — tanggal acara belum diisi' ?></option>
                  <?php endforeach; ?>
                </select>
                <small>Paket berakhir pada tanggal acara + <?= e($package['grace_days'] ?? 30) ?> hari.</small>
              </label>
              <?php if (!$targetWeddings): ?><p class="billing-target-warning">Buat undangan dan isi Data Acara terlebih dahulu.</p><?php endif; ?>
            <?php endif; ?>
            <button class="btn btn-primary full" type="submit"><?= $isCurrent ? 'Perpanjang Paket' : 'Buat Invoice' ?></button>
          </form>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="panel">
  <div class="panel-head"><div><h2>Riwayat Invoice</h2><p>Pantau status pembayaran dan paket yang pernah Anda pesan.</p></div></div>
  <div class="table-wrap"><table><thead><tr><th>Invoice</th><th>Paket</th><th>Total</th><th>Status</th><th>Metode</th><th>Tanggal</th><th>Aksi</th></tr></thead><tbody>
    <?php if (!$orders): ?><tr><td colspan="7" class="empty">Belum ada invoice.</td></tr><?php endif; ?>
    <?php foreach ($orders as $order): ?><tr><td><strong><?= e($order['invoice_number']) ?></strong></td><td><?= e($order['package_name']) ?><br><small><?= e(package_duration_label($order)) ?></small></td><td><?= e(format_rupiah($order['total_amount'])) ?></td><td><span class="badge <?= e(billing_status_class((string)$order['status'])) ?>"><?= e(billing_status_label((string)$order['status'])) ?></span></td><td><?= e(($order['payment_provider'] ?? 'manual') === 'midtrans' ? 'Midtrans' : 'Manual') ?><br><small><?= e($order['payment_method'] ?? '') ?></small></td><td><?= e(date('d M Y H:i', strtotime((string)$order['created_at']))) ?></td><td><a class="btn btn-small" href="<?= e(base_url('dashboard/billing.php?invoice=' . $order['id'])) ?>">Detail</a></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<?php dashboard_footer(); ?>
