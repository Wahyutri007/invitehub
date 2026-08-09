<?php
dashboard_header('Template Library');
if ($wedding) render_admin_assist_notice($wedding, $user);
?>
<?php if ($wedding): ?>
<section class="panel template-context-bar">
  <div>
    <p class="eyebrow">Target Undangan</p>
    <h2><?= e($wedding['title']) ?></h2>
    <p>Pilih template untuk mengganti susunan dan desain block. Gunakan mode aman agar isi undangan yang sudah Anda tulis tetap dipertahankan.</p>
  </div>
  <a class="btn btn-outline" href="<?= e(base_url('dashboard/weddings/edit.php?id=' . $wedding['id'])) ?>">Kembali ke Builder</a>
</section>
<?php else: ?>
<section class="panel template-context-bar">
  <div>
    <p class="eyebrow">Quick Start v4.9</p>
    <h2>Mulai dari layout siap pakai</h2>
    <p>Pilih template, lalu isi data utama acara. Semua komponen tetap dapat diubah melalui Visual Builder.</p>
  </div>
  <a class="btn btn-primary" href="<?= e(base_url('dashboard/weddings/create.php')) ?>">Mulai Kosong</a>
</section>
<?php endif; ?>

<?php $templateCatalogAction = base_url('dashboard/templates.php'); ?>
@include('shared.template-catalog-filter')
<section class="template-library-grid">
  <?php foreach ($templates as $template): ?>
    <?php
      $allowed = template_user_can_access($template, $user);
      $labels = [];
      $defs = default_wedding_blocks();
      foreach (array_slice($template['blocks'], 0, 6) as $block) {
          $labels[] = $defs[$block['type']]['label'] ?? ucfirst($block['type']);
      }
      $thumbnailUrl = safe_public_url((string)($template['preview_image'] ?? ''), true);
    ?>
    <article class="layout-template-card<?= !$allowed ? ' is-locked' : '' ?>" style="--template-primary:<?= e($template['primary_color']) ?>;--template-secondary:<?= e($template['secondary_color']) ?>;">
      <div class="layout-template-preview">
        <span class="layout-template-category"><?= e(ucfirst($template['category'])) ?></span>
        <?php if (!empty($template['is_premium'])): ?><span class="layout-template-premium">Premium</span><?php endif; ?>
        <div class="layout-template-phone layout-template-live-phone<?= $thumbnailUrl !== '' ? ' has-static-thumbnail' : '' ?>">
          <i></i>
          <?php if ($thumbnailUrl !== ''): ?><img class="catalog-static-thumbnail" src="<?= e($thumbnailUrl) ?>" alt="Preview <?= e($template['name']) ?>" width="390" height="760" loading="lazy" decoding="async" fetchpriority="low"><?php else: ?><iframe src="<?= e(base_url('dashboard/templates/preview.php?id=' . $template['id'] . '&thumbnail=1')) ?>" title="Preview <?= e($template['name']) ?>" loading="lazy" tabindex="-1"></iframe><?php endif; ?>
        </div>
        <button class="layout-template-preview-action" type="button" data-catalog-preview-open data-preview-title="<?= e($template['name']) ?>" data-preview-url="<?= e(base_url('dashboard/templates/preview.php?id=' . $template['id'])) ?>" data-preview-full-url="<?= e(base_url('dashboard/templates/preview.php?id=' . $template['id'])) ?>">Preview lengkap</button>
      </div>
      <div class="layout-template-body">
        <h3><?= e($template['name']) ?></h3>
        <p><?= e($template['description']) ?></p>
        <div class="layout-template-meta">
          <span><?= e($template['block_count']) ?> block</span>
          <span><?= e($template['theme_name'] ?: 'Tema fleksibel') ?></span>
        </div>
        <div class="layout-template-tags">
          <?php foreach ($labels as $label): ?><small><?= e($label) ?></small><?php endforeach; ?>
        </div>

        <?php if (!$allowed): ?>
          <div class="template-lock-note">Upgrade ke Basic/Premium untuk memakai template ini.</div>
        <?php elseif ($wedding): ?>
          <form method="post" class="template-apply-form" onsubmit="return confirm('Terapkan template ini ke undangan? Susunan block saat ini akan diganti.')">
            <?= app_csrf_field() ?>
            <input type="hidden" name="wedding_id" value="<?= e($wedding['id']) ?>">
            <input type="hidden" name="template_id" value="<?= e($template['id']) ?>">
            <label>Mode penerapan
              <select name="mode">
                <option value="design">Pertahankan isi, ganti desain & urutan</option>
                <option value="full">Gunakan contoh isi template</option>
              </select>
            </label>
            <button class="btn btn-primary full" type="submit">Terapkan Template</button>
          </form>
        <?php else: ?>
          <a class="btn btn-primary full" href="<?= e(base_url('dashboard/weddings/create.php?template=' . $template['id'])) ?>">Gunakan Template Ini</a>
        <?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
  <?php if (!$templates): ?><div class="template-catalog-empty"><strong>Template tidak ditemukan</strong><span>Ubah kata pencarian atau pilihan filter.</span></div><?php endif; ?>
</section>
@include('shared.template-catalog-pagination')

<section class="panel template-safety-note">
  <strong>Mode aman disarankan</strong>
  <p>“Pertahankan isi” hanya mengganti desain dan urutan komponen yang cocok. Data utama acara, media, RSVP, tamu, dan respons tidak dihapus.</p>
</section>
@include('shared.invitation-preview-modal')
<?php dashboard_footer(); ?>
