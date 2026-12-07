<?php
dashboard_header('Buat Undangan');
$samplePrimary = (string)($invitationTypeConfig['sample_primary'] ?? 'Nama Utama');
$sampleSecondary = (string)($invitationTypeConfig['sample_secondary'] ?? '');
$usesSecondary = !empty($invitationTypeConfig['uses_secondary']);

// The wireframe canvas below only knows a generic default color pair until
// something tells it otherwise. Previously that "something" was whichever of
// the 9 site themes happened to be round-robin-assigned to the template at
// seed time -- unrelated to the template's own palette -- so the canvas could
// render in a completely different color (even a different photo) than the
// card the user just clicked in the catalog. Pull the template's own colors
// and cover art here so the canvas actually matches what was picked.
$templateCoverPhoto = '';
if ($selectedTemplate) {
    foreach ($selectedTemplate['blocks'] as $block) {
        if (($block['type'] ?? '') === 'cover') {
            $templateCoverPhoto = safe_public_url((string)($block['style']['backgroundImage'] ?? ''), true);
            break;
        }
    }
}
$initialThemeId = (int)($_POST['theme_id'] ?? ($selectedTemplate['theme_id'] ?? 0));
$isFreshTemplateLoad = $selectedTemplate && !isset($_POST['theme_id']);
$templateExactPreviewUrl = $selectedTemplate ? base_url('dashboard/templates/preview.php?id=' . (int)$selectedTemplate['id']) : '';
?>
<form method="post" class="visual-create-form create-editor-v51<?= $selectedTemplate ? ' create-template-preview-active' : '' ?>" data-create-builder>
  <?= app_csrf_field() ?>
  <input type="hidden" name="section_data" data-create-section-data value="<?= e(json_encode($builderPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">
  <input type="hidden" name="template_id" value="<?= e($selectedTemplateId) ?>">

  <header class="create-editor-topbar">
    <div class="create-editor-heading"><a href="<?= e(base_url('dashboard/weddings/index.php')) ?>" class="builder-back-link">Kembali</a><div><p class="eyebrow">Visual Editor</p><h2>Undangan Baru</h2></div></div>
    <?php if ($selectedTemplate): ?><div class="create-template-state"><span>Template</span><strong><?= e($selectedTemplate['name']) ?></strong></div><?php endif; ?>
    <div class="visual-toolbar-actions"><span class="save-state" data-builder-save-state>Belum disimpan</span><button class="btn btn-primary" type="submit">Simpan &amp; Lanjutkan</button></div>
  </header>

  <div class="visual-builder-layout"<?= $selectedTemplate ? ' style="grid-template-columns:minmax(520px,1fr) 360px"' : '' ?>>
    <aside class="visual-palette panel-lite"<?= $selectedTemplate ? ' hidden' : '' ?>>
      <div class="create-panel-head"><strong>Komponen</strong><select class="create-category-select" data-create-category-filter aria-label="Filter jenis komponen"><option value="current">Sesuai jenis acara</option><option value="all">Semua komponen</option></select><input type="search" placeholder="Cari komponen" data-create-component-search></div>
      <div class="component-palette" data-component-palette>
        <?php foreach ($sectionDefaults as $key => $section): ?>
          <button class="component-card component-card-<?= e($key) ?>" type="button" draggable="true" data-builder-block data-section-key="<?= e($key) ?>" data-label="<?= e($section['label']) ?>" data-title="<?= e($payloadByKey[$key]['title'] ?? $section['title']) ?>" data-description="<?= e($section['description']) ?>" data-locked="<?= !empty($section['locked']) ? '1' : '0' ?>" data-component-category="<?= e($section['category'] ?? 'general') ?>" data-search-text="<?= e(strtolower($section['label'] . ' ' . $section['title'] . ' ' . ($section['description'] ?? ''))) ?>" <?= in_array($key, $visibleKeys, true) ? 'disabled' : '' ?>>
            <span class="component-visual-thumb component-thumb-<?= e($key) ?>" aria-hidden="true"><small><?= e($section['label']) ?></small><strong><?= e($payloadByKey[$key]['title'] ?? $section['title']) ?></strong><span class="component-thumb-demo"><i></i><i></i><i></i><i></i></span></span>
            <span class="component-card-meta"><strong><?= e($section['label']) ?></strong><b class="component-action"><?= in_array($key, $visibleKeys, true) ? 'Dipakai' : 'Tambah' ?></b></span>
          </button>
        <?php endforeach; ?>
      </div>
    </aside>

    <main class="visual-canvas-panel panel-lite">
      <div class="create-canvas-toolbar">
        <?php if ($selectedTemplate): ?>
          <div><strong>Preview Template</strong><small><?= e($selectedTemplate['name']) ?></small></div><a class="btn btn-small btn-outline" target="_blank" rel="noopener" href="<?= e($templateExactPreviewUrl) ?>">Buka tab baru</a>
        <?php else: ?>
          <div class="create-device-switcher"><button type="button" class="is-active" data-create-device="mobile">Mobile</button><button type="button" data-create-device="tablet">Tablet</button><button type="button" data-create-device="desktop">Desktop</button></div><label class="create-zoom-control">Zoom <input type="range" min="55" max="110" value="82" step="1" data-create-zoom><output data-create-zoom-output>82%</output></label>
        <?php endif; ?>
      </div>
      <?php if ($selectedTemplate): ?>
        <div class="v44-canvas-stage create-template-exact-stage">
          <div class="v44-browser-frame">
            <div class="v44-browser-bar"><span></span><span></span><span></span><em><?= e($selectedTemplate['slug'] ?? 'template-preview') ?></em></div>
            <iframe src="<?= e($templateExactPreviewUrl) ?>" title="Preview template <?= e($selectedTemplate['name']) ?>"></iframe>
          </div>
        </div>
      <?php endif; ?>
      <div class="create-canvas-stage" data-create-stage<?= $selectedTemplate ? ' hidden' : '' ?>>
        <div class="create-stage-drop-state" data-create-drop-state><strong>Tambah ke canvas</strong><span data-create-drop-label></span></div>
        <div class="create-live-frame device-mobile" data-create-frame><div class="create-live-page" data-create-canvas>
          <div class="canvas-empty" data-canvas-empty><strong>Canvas kosong</strong><span>Tambahkan komponen dari panel kiri.</span></div>
          <?php foreach ($visibleKeys as $key):
            $section = $sectionDefaults[$key];
            $item = $payloadByKey[$key] ?? [];
            // Prefer the selected template's own copy for the section blurb so the
            // canvas preview actually reflects what was clicked in the catalog,
            // instead of always showing the generic per-component description.
            $liveDescription = trim((string)($item['subtitle'] ?? '')) ?: trim((string)($item['body'] ?? '')) ?: $section['description'];
            $hasTemplatePhoto = $key === 'cover' && $templateCoverPhoto !== '';
          ?>
            <section class="create-canvas-block create-live-section create-section-<?= e($key) ?><?= $key === 'cover' ? ' is-selected' : '' ?><?= $hasTemplatePhoto ? ' has-template-photo' : '' ?>" draggable="true" data-create-block data-section-key="<?= e($key) ?>" data-label="<?= e($section['label']) ?>" data-description="<?= e($liveDescription) ?>" data-locked="<?= !empty($section['locked']) ? '1' : '0' ?>" data-title="<?= e($item['title'] ?? $section['title']) ?>"<?= $hasTemplatePhoto ? ' style="--template-cover-photo:url(\'' . e($templateCoverPhoto) . '\')"' : '' ?>>
              <div class="create-selection-toolbar"><button class="create-drag-handle" type="button" title="Geser section">Geser</button><span><?= e($section['label']) ?></span><button type="button" data-create-inline-up>Naik</button><button type="button" data-create-inline-down>Turun</button><?php if (!empty($section['locked'])): ?><b>Wajib</b><?php else: ?><button class="danger" type="button" data-remove-create-block>Hapus</button><?php endif; ?></div>
              <div class="create-section-visual"><small class="create-section-kicker"><?= e($section['label']) ?></small><span class="create-live-wedding-title" data-live-wedding-title><?= e($createOld('title', $invitationTypeConfig['default_title'])) ?></span><h3 contenteditable="true" spellcheck="false" data-create-inline-title data-create-block-title><?= e($item['title'] ?? $section['title']) ?></h3><div class="create-cover-names"><strong data-live-bride><?= e($samplePrimary) ?></strong><i data-live-name-separator <?= !$usesSecondary ? 'hidden' : '' ?>>&amp;</i><strong data-live-groom <?= !$usesSecondary ? 'hidden' : '' ?>><?= e($sampleSecondary) ?></strong></div><p data-create-live-description><?= e($liveDescription) ?></p><div class="create-section-demo" aria-hidden="true"><i></i><i></i><i></i><i></i></div><span class="create-demo-button"><?= e(trim((string)($item['button_label'] ?? '')) ?: 'Lihat Detail') ?></span></div>
            </section>
          <?php endforeach; ?>
        </div></div>
      </div>
    </main>

    <aside class="visual-inspector panel-lite">
      <div class="create-panel-head create-inspector-head"><div><strong>Pengaturan</strong><small data-selected-section-label>Cover Pembuka</small></div></div>
      <div class="inspector-section selected-section-inspector"<?= $selectedTemplate ? ' hidden' : '' ?>><label>Judul section<input type="text" data-selected-section-title value="<?= e($payloadByKey['cover']['title'] ?? $sectionDefaults['cover']['title']) ?>"></label><div class="section-order-actions"><button class="btn btn-small" type="button" data-selected-up>Naik</button><button class="btn btn-small" type="button" data-selected-down>Turun</button><button class="btn btn-small btn-danger" type="button" data-selected-remove>Hapus</button></div></div>
      <details class="inspector-details" open><summary>Data utama</summary><div class="inspector-fields">
        <label>Jenis undangan<select name="invitation_type" data-invitation-type-select><?php foreach ($invitationTypes as $typeKey => $type): ?><option value="<?= e($typeKey) ?>" data-default-title="<?= e($type['default_title']) ?>" data-cover-title="<?= e($type['cover_title']) ?>" data-primary-label="<?= e($type['primary_label']) ?>" data-secondary-label="<?= e($type['secondary_label']) ?>" data-sample-primary="<?= e($type['sample_primary']) ?>" data-sample-secondary="<?= e($type['sample_secondary']) ?>" data-uses-secondary="<?= !empty($type['uses_secondary']) ? '1' : '0' ?>" <?= $invitationType === $typeKey ? 'selected' : '' ?>><?= e($type['label']) ?></option><?php endforeach; ?></select></label>
        <label>Judul undangan<input type="text" name="title" required value="<?= $createOld('title', $templateDefaultTitle ?: $invitationTypeConfig['default_title']) ?>" data-preview-title></label>
        <div class="field-pair"><label><span data-primary-field-label><?= e($invitationTypeConfig['primary_label']) ?></span><input type="text" name="bride_name" required value="<?= $createOld('bride_name', $templateDefaultPrimary) ?>" data-preview-bride placeholder="<?= e($samplePrimary) ?>"></label><label>Panggilan / nama singkat<input type="text" name="bride_nickname" value="<?= $createOld('bride_nickname', $templateDefaultPrimaryNick) ?>" data-preview-bride-nick></label></div>
        <div class="field-pair" data-secondary-field-row><label><span data-secondary-field-label><?= e($invitationTypeConfig['secondary_label']) ?></span><input type="text" name="groom_name" <?= $usesSecondary ? 'required' : '' ?> value="<?= $createOld('groom_name', $templateDefaultSecondary) ?>" data-preview-groom placeholder="<?= e($sampleSecondary) ?>"></label><label>Panggilan / nama singkat<input type="text" name="groom_nickname" value="<?= $createOld('groom_nickname', $templateDefaultSecondaryNick) ?>" data-preview-groom-nick></label></div>
        <?php if (is_super_admin($user) || !empty($user['allow_custom_slug'])): ?><label>Custom slug / link<input type="text" name="slug" value="<?= $createOld('slug') ?>" placeholder="undangan-acara"></label><?php else: ?><p class="field-note">Slug dibuat otomatis sesuai paket akun.</p><?php endif; ?>
        <div class="field-pair"><label>Tema<select name="theme_id" data-preview-theme><?php foreach ($themes as $t):
          // The dropdown itself always lists each theme's real color so picking
          // one explicitly still works as expected. Only the option that was
          // auto-attached to the selected template (on first load, before the
          // user has touched this field) borrows the template's own palette,
          // so the canvas swatch matches the catalog card instead of whatever
          // theme happened to be round-robin-assigned to that template.
          $isTemplateOption = $isFreshTemplateLoad && (int)$t['id'] === (int)($selectedTemplate['theme_id'] ?? 0);
          $optionPrimary = $isTemplateOption ? $selectedTemplate['primary_color'] : $t['primary_color'];
          $optionSecondary = $isTemplateOption ? $selectedTemplate['secondary_color'] : $t['secondary_color'];
        ?><option value="<?= e($t['id']) ?>" data-primary="<?= e($optionPrimary) ?>" data-secondary="<?= e($optionSecondary) ?>" <?= $initialThemeId === (int)$t['id'] ? 'selected' : '' ?> <?= !empty($t['is_premium']) && !$canPremiumThemes ? 'disabled' : '' ?>><?= e($t['name']) ?><?= $t['is_premium'] ? ($canPremiumThemes ? ' - Premium' : ' - Premium (Upgrade)') : '' ?></option><?php endforeach; ?></select></label><label>Status<select name="status"><option value="draft" <?= (($_POST['status'] ?? 'draft') === 'draft') ? 'selected' : '' ?>>Draft</option><option value="published" <?= (($_POST['status'] ?? '') === 'published') ? 'selected' : '' ?>>Published</option></select></label></div>
      </div></details>
      <details class="inspector-details"><summary>Cover &amp; kutipan</summary><div class="inspector-fields"><label>Pesan / kutipan<textarea name="quote" rows="4" placeholder="Tulis pesan, doa, atau kutipan untuk tamu."><?= $createOld('quote', $templateDefaultQuote) ?></textarea></label><label>URL cover foto<input type="url" name="cover_photo" value="<?= $createOld('cover_photo', $templateCoverPhoto) ?>" placeholder="https://..." data-preview-cover></label><label>URL musik MP3<input type="url" name="music_url" value="<?= $createOld('music_url') ?>" placeholder="https://.../musik.mp3"></label></div></details>
    </aside>
  </div>
</form>
<?php dashboard_footer(); ?>
