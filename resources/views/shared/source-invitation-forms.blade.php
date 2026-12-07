<?php $disabled = !empty($isPreview); $savedRsvp = $guestRsvp ?? []; ?>
<div id="rsvp-done"><?php if (request('rsvp') === 'success'): ?><p role="status">Konfirmasi kehadiran tersimpan.</p><?php endif; ?></div>
<form method="post" action="<?= e(base_url('api/rsvp.php')) ?>" <?= $disabled ? 'data-preview-form' : 'data-local-invitation-form' ?> class="source-local-form">
  <?= app_csrf_field() ?>
  <input type="hidden" name="wedding_id" value="<?= e($wedding['id']) ?>">
  <input type="hidden" name="guest_id" value="<?= e($guest['id'] ?? '') ?>">
  <input type="hidden" name="guest_token" value="<?= e($guest['personal_slug'] ?? '') ?>">
  <label>Nama<input name="guest_name" value="<?= e($guest['guest_name'] ?? '') ?>" required <?= $guest ? 'readonly' : '' ?>></label>
  <label>Kehadiran<select name="attendance"><?php foreach (['hadir' => 'Hadir', 'tidak_hadir' => 'Tidak hadir', 'ragu' => 'Masih ragu'] as $value => $label): ?><option value="<?= e($value) ?>" <?= ($savedRsvp['attendance'] ?? 'hadir') === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
  <label>Jumlah tamu<input type="number" name="pax" min="1" max="<?= e($guest['max_pax'] ?? 10) ?>" value="<?= e(max(1, (int) ($savedRsvp['pax'] ?? 1))) ?>"></label>
  <label>Pesan<textarea name="message" rows="3"><?= e($savedRsvp['message'] ?? '') ?></textarea></label>
  <button type="submit" class="btn bg-primary">Konfirmasi Kehadiran</button>
</form>
<div id="comments"><?php if (request('comment') === 'success'): ?><p role="status">Ucapan tersimpan.</p><?php endif; ?></div>
<form method="post" action="<?= e(base_url('api/comment.php')) ?>" <?= $disabled ? 'data-preview-form' : 'data-local-invitation-form' ?> class="source-local-form">
  <?= app_csrf_field() ?>
  <input type="hidden" name="wedding_id" value="<?= e($wedding['id']) ?>">
  <input type="hidden" name="guest_id" value="<?= e($guest['id'] ?? '') ?>">
  <input type="hidden" name="guest_token" value="<?= e($guest['personal_slug'] ?? '') ?>">
  <label>Nama<input name="guest_name" value="<?= e($guest['guest_name'] ?? '') ?>" required <?= $guest ? 'readonly' : '' ?>></label>
  <label>Ucapan<textarea name="comment" rows="4" maxlength="1500" required></textarea></label>
  <button type="submit" class="btn bg-primary">Kirim Ucapan</button>
</form>
<?php foreach ($comments ?? [] as $comment): ?><article><strong><?= e($comment['guest_name']) ?></strong><p><?= e($comment['comment']) ?></p></article><?php endforeach; ?>
