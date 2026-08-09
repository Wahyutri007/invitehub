<?php
public_header('Lupa Password - ' . APP_NAME);
$flashes = get_flashes();
?>
<main class="auth-page">
  <section class="auth-card auth-card-wide">
    <a class="brand center auth-brand-logo" href="<?= e(base_url('index.php')) ?>"><img src="<?= e(brand_logo_url()) ?>" alt="<?= e(brand_name()) ?>" class="auth-brand-image"></a>
    <div class="auth-status-icon">↻</div>
    <h1>Lupa password?</h1>
    <p>Masukkan email akun. Kami akan membuat link reset password yang berlaku dalam waktu terbatas.</p>
    <?php if (mail_local_log_only()): ?><div class="alert alert-warning"><strong>Mode tanpa SMTP:</strong> link reset dibuat secara lokal dan pemulihan dibantu oleh Super Admin.</div><?php endif; ?>
    <?php if (!$schemaReady): ?><div class="alert alert-danger">Upgrade Sistem v5.9.0 belum dijalankan.</div><?php endif; ?>
    <?php foreach ($flashes as $f): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endforeach; ?>
    <form method="post" class="form-grid single">
      <?= app_csrf_field() ?>
      <label>Email akun<input type="email" name="email" autocomplete="email" required value="<?= e(post('email')) ?>"></label>
      <button class="btn btn-primary full" type="submit" <?= !$schemaReady ? 'disabled' : '' ?>>Kirim Link Reset Password</button>
    </form>
    <p class="auth-switch"><a href="<?= e(base_url('auth/login.php')) ?>">Kembali ke Login</a></p>
  </section>
</main>
<?php public_footer(); ?>
