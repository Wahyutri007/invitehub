<?php
public_header('Reset Password - ' . APP_NAME);
$flashes = get_flashes();
?>
<main class="auth-page">
  <section class="auth-card auth-card-wide">
    <a class="brand center auth-brand-logo" href="<?= e(base_url('index.php')) ?>"><img src="<?= e(brand_logo_url()) ?>" alt="<?= e(brand_name()) ?>" class="auth-brand-image"></a>
    <div class="auth-status-icon">⌁</div>
    <h1>Buat password baru</h1>
    <p>Gunakan password kuat yang belum pernah digunakan pada akun ini.</p>
    <?php foreach ($flashes as $f): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endforeach; ?>
    <?php if (!$tokenData): ?>
      <div class="alert alert-danger">Link reset tidak valid, sudah digunakan, atau telah kedaluwarsa.</div>
      <a class="btn btn-primary full" href="<?= e(base_url('auth/forgot-password.php')) ?>">Minta Link Reset Baru</a>
    <?php else: ?>
      <form method="post" class="form-grid single">
        <?= app_csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
        <label>Password Baru<input type="password" name="password" minlength="10" autocomplete="new-password" required><small>Minimal 10 karakter, huruf besar, huruf kecil, dan angka.</small></label>
        <label>Konfirmasi Password<input type="password" name="password_confirm" minlength="10" autocomplete="new-password" required></label>
        <button class="btn btn-primary full" type="submit">Simpan Password Baru</button>
      </form>
    <?php endif; ?>
    <p class="auth-switch"><a href="<?= e(base_url('auth/login.php')) ?>">Kembali ke Login</a></p>
  </section>
</main>
<?php public_footer(); ?>
