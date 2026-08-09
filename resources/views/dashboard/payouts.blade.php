<?php
dashboard_header('Saldo & Pencairan');
?>
<?php if (!$schemaReady): ?>
  <div class="alert alert-warning"><strong>Modul pencairan belum aktif.</strong> Minta Super Admin menjalankan <em>Upgrade Sistem v6.8.0</em> terlebih dahulu.</div>
<?php endif; ?>

<section class="stat-grid">
  <article><span>Saldo Tersedia</span><strong><?= e(format_rupiah($balance['available_amount'])) ?></strong><p>Siap diajukan untuk pencairan.</p></article>
  <article><span>Sedang Ditahan</span><strong><?= e(format_rupiah($balance['held_amount'])) ?></strong><p>Terkunci oleh pengajuan berjalan.</p></article>
  <article><span>Total Dicairkan</span><strong><?= e(format_rupiah($balance['lifetime_paid'])) ?></strong><p>Akumulasi pencairan berhasil.</p></article>
  <article><span>Terpakai Hari Ini</span><strong><?= e(format_rupiah($dailyUsed)) ?></strong><p><?= (int)$settings['daily_limit_amount'] > 0 ? 'Limit harian ' . e(format_rupiah((int)$settings['daily_limit_amount'])) : 'Tanpa limit harian.' ?></p></article>
</section>

<?php if (trim((string)($settings['request_instructions'] ?? '')) !== ''): ?>
  <div class="alert alert-info"><?= e($settings['request_instructions']) ?></div>
<?php endif; ?>

<section class="panel">
  <div class="panel-head">
    <div><h2>Rekening Tujuan</h2><p>Tambahkan rekening bank penerima. Bila Iris aktif, nama pemilik diverifikasi otomatis ke bank.</p></div>
  </div>
  <form method="post" class="package-form">
    <?= app_csrf_field() ?><input type="hidden" name="action" value="save_account">
    <div class="package-form-grid package-form-grid-3">
      <label>Bank
        <select name="bank_code" required>
          <?php foreach ($banks as $bank): ?>
            <option value="<?= e($bank['code']) ?>"><?= e($bank['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Nomor Rekening<input type="text" name="account_number" inputmode="numeric" maxlength="30" required></label>
      <label>Nama Pemilik Rekening<input type="text" name="account_name" maxlength="160" required></label>
      <label>Label (opsional)<input type="text" name="label" maxlength="80" placeholder="Contoh: Rekening utama"></label>
    </div>
    <div class="form-actions"><button class="btn btn-primary" type="submit" <?= $schemaReady ? '' : 'disabled' ?>>Simpan Rekening</button></div>
  </form>

  <div class="table-wrap"><table><thead><tr>
    <th>Bank</th><th>Rekening</th><th>Status</th><th>Utama</th><th>Aksi</th>
  </tr></thead><tbody>
    <?php if (!$accounts): ?><tr><td colspan="5" class="empty">Belum ada rekening tujuan.</td></tr><?php endif; ?>
    <?php foreach ($accounts as $account): ?>
      <tr>
        <td><strong><?= e(strtoupper((string)$account['bank_code'])) ?></strong><?php if (!empty($account['label'])): ?><br><small><?= e($account['label']) ?></small><?php endif; ?></td>
        <td><?= e($account['account_number']) ?><br><small><?= e($account['account_name']) ?></small></td>
        <td>
          <span class="badge <?= $account['status'] === 'verified' ? 'badge-active' : ($account['status'] === 'blocked' ? 'badge-archived' : 'badge-draft') ?>"><?= e($account['status']) ?></span>
          <?php if (!empty($account['verify_message'])): ?><br><small><?= e($account['verify_message']) ?></small><?php endif; ?>
        </td>
        <td><?= (int)$account['is_default'] === 1 ? 'Ya' : '-' ?></td>
        <td class="actions">
          <?php if ((int)$account['is_default'] !== 1): ?>
            <form method="post"><?= app_csrf_field() ?><input type="hidden" name="action" value="default_account"><input type="hidden" name="account_id" value="<?= e($account['id']) ?>"><button class="btn btn-small btn-outline" type="submit">Jadikan Utama</button></form>
          <?php endif; ?>
          <form method="post" onsubmit="return confirm('Hapus rekening ini?');"><?= app_csrf_field() ?><input type="hidden" name="action" value="delete_account"><input type="hidden" name="account_id" value="<?= e($account['id']) ?>"><button class="btn btn-small btn-outline" type="submit">Hapus</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody></table></div>
</section>

<section class="panel">
  <div class="panel-head">
    <div><h2>Ajukan Pencairan</h2><p>Minimal <?= e(format_rupiah((int)$settings['min_amount'])) ?><?= (int)$settings['max_amount'] > 0 ? ', maksimal ' . e(format_rupiah((int)$settings['max_amount'])) . ' per pengajuan' : '' ?>. Biaya admin <?= e(format_rupiah((int)$settings['admin_fee'])) ?> dipotong dari nominal.</p></div>
    <span class="badge <?= !empty($settings['requests_enabled']) ? 'badge-active' : 'badge-archived' ?>"><?= !empty($settings['requests_enabled']) ? 'Dibuka' : 'Ditutup' ?></span>
  </div>
  <?php if (!$accounts): ?>
    <div class="alert alert-warning">Tambahkan rekening tujuan terlebih dahulu sebelum mengajukan pencairan.</div>
  <?php else: ?>
    <form method="post" class="package-form">
      <?= app_csrf_field() ?><input type="hidden" name="action" value="request_payout">
      <div class="package-form-grid package-form-grid-3">
        <label>Rekening Tujuan
          <select name="payout_account_id" required>
            <?php foreach ($accounts as $account): ?>
              <?php if ($account['status'] === 'blocked') continue; ?>
              <option value="<?= e($account['id']) ?>" <?= (int)$account['is_default'] === 1 ? 'selected' : '' ?>><?= e(strtoupper((string)$account['bank_code']) . ' • ' . $account['account_number'] . ' • ' . $account['account_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Nominal (Rp)<input type="number" name="amount" min="<?= e((int)$settings['min_amount']) ?>" step="1000" value="<?= e((int)$settings['min_amount']) ?>" required></label>
        <label>Catatan (opsional)<input type="text" name="user_note" maxlength="200"></label>
      </div>
      <div class="form-actions"><button class="btn btn-primary" type="submit" <?= (!$schemaReady || empty($settings['requests_enabled'])) ? 'disabled' : '' ?>>Ajukan Pencairan</button></div>
    </form>
  <?php endif; ?>
</section>

<section class="panel">
  <div class="panel-head"><div><h2>Riwayat Pengajuan</h2><p>Saldo ditahan sejak pengajuan dibuat dan dikembalikan otomatis jika ditolak atau gagal.</p></div></div>
  <div class="table-wrap"><table><thead><tr>
    <th>Kode</th><th>Tujuan</th><th>Nominal</th><th>Status</th><th>Waktu</th><th>Aksi</th>
  </tr></thead><tbody>
    <?php if (!$requests): ?><tr><td colspan="6" class="empty">Belum ada pengajuan pencairan.</td></tr><?php endif; ?>
    <?php foreach ($requests as $payout): ?>
      <tr id="request-<?= e($payout['id']) ?>">
        <td><strong><?= e($payout['reference_code']) ?></strong><?php if (!empty($payout['iris_reference_no'])): ?><br><small>Iris: <?= e($payout['iris_reference_no']) ?></small><?php endif; ?></td>
        <td><?= e(strtoupper((string)$payout['bank_code'])) ?> <?= e($payout['account_number']) ?><br><small><?= e($payout['account_name']) ?></small></td>
        <td><?= e(format_rupiah($payout['amount'])) ?><br><small>Diterima <?= e(format_rupiah($payout['net_amount'])) ?></small></td>
        <td>
          <span class="badge <?= e(payout_status_class((string)$payout['status'])) ?>"><?= e(payout_status_label((string)$payout['status'])) ?></span>
          <?php if (!empty($payout['admin_note'])): ?><br><small><?= e($payout['admin_note']) ?></small><?php endif; ?>
        </td>
        <td><?= e(date('d M Y H:i', strtotime((string)$payout['created_at']))) ?></td>
        <td class="actions">
          <?php if ((string)$payout['status'] === 'pending_review'): ?>
            <form method="post" onsubmit="return confirm('Batalkan pengajuan ini?');"><?= app_csrf_field() ?><input type="hidden" name="action" value="cancel_request"><input type="hidden" name="request_id" value="<?= e($payout['id']) ?>"><button class="btn btn-small btn-outline" type="submit">Batalkan</button></form>
          <?php else: ?>-<?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody></table></div>
</section>

<section class="panel">
  <div class="panel-head"><div><h2>Mutasi Saldo</h2><p>50 pergerakan saldo terakhir pada akun Anda.</p></div></div>
  <div class="table-wrap"><table><thead><tr>
    <th>Waktu</th><th>Jenis</th><th>Nominal</th><th>Saldo Tersedia</th><th>Catatan</th>
  </tr></thead><tbody>
    <?php if (!$ledger): ?><tr><td colspan="5" class="empty">Belum ada mutasi saldo.</td></tr><?php endif; ?>
    <?php foreach ($ledger as $entry): ?>
      <tr>
        <td><?= e(date('d M Y H:i', strtotime((string)$entry['created_at']))) ?></td>
        <td><?= e($entry['entry_type']) ?></td>
        <td><?= e(($entry['direction'] === 'credit' ? '+ ' : '- ') . format_rupiah($entry['amount'])) ?></td>
        <td><?= e(format_rupiah($entry['balance_after'])) ?></td>
        <td><?= e($entry['note'] ?? '') ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody></table></div>
</section>
<?php dashboard_footer(); ?>
