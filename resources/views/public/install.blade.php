<?php
public_header('Install - ' . APP_NAME);
?>
<main class="auth-page">
  <section class="auth-card install-card">
    <img src="<?= e(brand_mark_url()) ?>" alt="<?= e(brand_name()) ?>" class="logo-pill-image">
    <h1>Install <?= e(APP_NAME) ?> v<?= e(APP_VERSION) ?></h1>
    <p>Installer membuat tabel database, paket awal, tema, dan akun Super Admin pertama. Setelah selesai, installer otomatis terkunci.</p>

    <?php if ($installed): ?>
      <div class="alert alert-success">Instalasi berhasil. Segera hapus atau rename file <strong>install.php</strong>.</div>
      <a class="btn btn-primary full" href="<?= e(base_url('auth/login.php')) ?>">Login Super Admin</a>
    <?php else: ?>
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post" class="form-grid single" autocomplete="off">
        <?= app_csrf_field() ?>
        <label>Nama Super Admin<input type="text" name="name" value="<?= e(post('name', 'Super Admin')) ?>" required></label>
        <label>Email Login<input type="email" name="email" value="<?= e(post('email')) ?>" required></label>
        <label>Password Kuat<input type="password" name="password" minlength="10" autocomplete="new-password" required><small>Minimal 10 karakter, terdiri dari huruf besar, huruf kecil, dan angka.</small></label>
        <button class="btn btn-primary full" type="submit">Install Sekarang</button>
      </form>
      <p class="muted small">Gunakan database kosong dan pastikan konfigurasi rahasia di <code>.env</code> atau environment variable sudah benar.</p>
    <?php endif; ?>
  </section>
</main>
<?php public_footer(); ?>
