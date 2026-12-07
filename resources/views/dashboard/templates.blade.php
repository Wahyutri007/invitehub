<?php
dashboard_header('Desain undangan', 'catalog-dashboard');
if ($wedding) render_admin_assist_notice($wedding, $user);
?>
<link rel="stylesheet" href="<?= e(base_url('assets/css/design-catalog.css?v=4')) ?>">
<div class="design-page">
  <?php if ($wedding): ?>
  <section class="dc-dashboard-context">
    <div><strong><?= e($wedding['title']) ?></strong><p>Mode “Pertahankan isi” mengganti desain dan urutan komponen sambil menjaga isi undanganmu.</p></div>
    <a href="<?= e(base_url('dashboard/weddings/edit.php?id='.(int) $wedding['id'])) ?>">Kembali ke editor <span aria-hidden="true">↗</span></a>
  </section>
  <?php endif; ?>
  @include('shared.design-catalog', ['catalogAction' => base_url('dashboard/templates.php'), 'catalogDashboard' => true])
</div>
<script src="<?= e(base_url('assets/js/design-catalog.js?v=1')) ?>" defer></script>
<?php dashboard_footer(); ?>
