<?php
dashboard_header('Template Studio');
$templateStatus = ($template['status'] ?? 'inactive') === 'active' ? 'Terbit' : 'Draft';
?>
<script>document.documentElement.classList.add('visual-builder-page');</script>
<section class="true-builder-shell template-studio-shell" data-true-builder data-template-studio>
  <script type="application/json" data-builder-initial><?= json_encode($initialPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

  <header class="true-builder-toolbar">
    <div class="true-builder-title">
      <a class="builder-back-link" href="<?= e(base_url('dashboard/admin/templates.php')) ?>" title="Kembali ke katalog template">Kembali</a>
      <div><p class="eyebrow">Template Studio</p><h2><?= e($template['name']) ?></h2></div>
    </div>
    <div class="true-builder-actions">
      <span class="template-workflow-status <?= $templateStatus === 'Terbit' ? 'is-active' : '' ?>" data-template-workflow-status><?= e($templateStatus) ?></span>
      <span class="builder-save-indicator" data-v44-save-state aria-live="polite"><i></i><span>Semua perubahan tersimpan</span></span>
      <div class="builder-history-actions" aria-label="Riwayat perubahan">
        <button class="builder-tool-button" type="button" data-v44-undo title="Undo">Undo</button>
        <button class="builder-tool-button" type="button" data-v44-redo title="Redo">Redo</button>
      </div>
      <button class="btn btn-outline" type="button" data-v44-save>Simpan</button>
      <button class="btn btn-outline" type="button" data-v461-open-preview>Preview</button>
      <button class="btn btn-primary" type="button" data-template-publish><?= $templateStatus === 'Terbit' ? 'Tarik dari Katalog' : 'Terbitkan' ?></button>
    </div>
  </header>

  <div class="true-builder-grid">
    <aside class="true-builder-palette">
      <div class="builder-sidebar-tabs" role="tablist" aria-label="Aset template">
        <button type="button" class="is-active" data-v50-sidebar-tab="components">Komponen</button>
        <button type="button" data-v50-sidebar-tab="media">Media</button>
        <button type="button" data-v50-sidebar-tab="photo-frames">Frame Foto</button>
        <button type="button" data-v50-sidebar-tab="decorations">Ornamen</button>
        <button type="button" data-v50-sidebar-tab="frames">Bingkai</button>
        <button type="button" data-v50-sidebar-tab="openings">Opening</button>
      </div>

      <div class="builder-sidebar-panel is-active" data-v50-sidebar-panel="components">
        <div class="v44-palette-search"><input type="search" placeholder="Cari komponen" data-v44-component-search></div>
        <div class="v44-component-list" data-v44-palette>
          <?php foreach ($blockDefinitions as $type => $definition): ?>
            <button class="v44-component v64-component-<?= e($type) ?>" type="button" draggable="true" data-v44-add-type="<?= e($type) ?>" data-search-text="<?= e(strtolower($definition['label'] . ' ' . $definition['description'])) ?>">
              <span class="v52-palette-preview v52-renderer-<?= e($definition['renderer'] ?? 'content') ?>"><small><?= e($definition['icon']) ?></small><strong><?= e($definition['title']) ?></strong><i></i><i></i><i></i></span>
              <div><strong><?= e($definition['label']) ?></strong><small><?= e($definition['description']) ?></small></div>
            </button>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="builder-sidebar-panel" data-v50-sidebar-panel="media">
        <form class="v50-media-uploader" data-v50-media-upload enctype="multipart/form-data">
          <label class="v50-media-drop" data-v50-media-upload-drop>
            <input type="file" accept="image/jpeg,image/png,image/webp" multiple data-v50-media-file>
            <strong>Upload gambar</strong><span>JPG, PNG, atau WebP</span>
          </label>
          <div class="v50-upload-status" data-v50-upload-status aria-live="polite"></div>
        </form>
        <div class="v50-media-search"><input type="search" placeholder="Cari gambar" data-v50-media-search></div>
        <div class="v50-media-library" data-v50-media-library>
          <?php if (!$mediaImages): ?><div class="v50-media-empty" data-v50-media-empty>Library masih kosong.</div><?php endif; ?>
          <?php foreach ($mediaImages as $asset): ?>
            <article class="v50-media-item" draggable="true" data-v50-media-item data-media-url="<?= e($asset['url']) ?>" data-media-name="<?= e($asset['original_name']) ?>">
              <button type="button" class="v50-media-thumb" data-v50-use-media title="Gunakan sebagai background"><img src="<?= e($asset['url']) ?>" alt="<?= e($asset['original_name']) ?>" loading="lazy"></button>
              <div><strong title="<?= e($asset['original_name']) ?>"><?= e($asset['original_name']) ?></strong><button type="button" data-v54-use-decoration>Tempel</button><button type="button" data-v50-set-cover>Cover</button></div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
      @include('shared.builder-decoration-library')
      @include('shared.builder-special-assets')
      @include('shared.builder-photo-library')
    </aside>

    <main class="true-builder-canvas-pane">
     <div class="builder-canvas-toolbar">
       <div><strong>Canvas Template</strong><small data-v50-canvas-selection>Mobile preview</small></div>
       <div class="studio-canvas-actions">
         <label class="studio-cover-quick-upload" title="Upload dan pasang foto cover">
           <input type="file" accept="image/jpeg,image/png,image/webp" data-v64-cover-file>
           Ganti Foto
         </label>
         <span class="studio-cover-quick-status" data-v64-cover-status></span>
         <div class="device-switcher" data-v44-device-switcher>
           <button type="button" data-device="desktop" title="Desktop">Desktop</button>
           <button type="button" data-device="tablet" title="Tablet">Tablet</button>
           <button type="button" data-device="mobile" class="is-active" title="Mobile">Mobile</button>
         </div>
         <label class="studio-zoom" title="Zoom canvas"><span>Zoom</span><input type="range" min="60" max="110" value="90" step="5" data-v64-canvas-zoom><output data-v64-canvas-zoom-output>90%</output></label>
       </div>
     </div>
      <div class="v44-layer-strip" data-v44-layers aria-label="Urutan komponen"></div>
      <div class="v44-canvas-stage device-mobile" data-v44-stage>
        <div class="v50-canvas-drop-overlay" data-v50-canvas-drop><strong data-v50-canvas-drop-title>Lepas di canvas</strong><span data-v50-canvas-drop-subtitle></span></div>
        <div class="v44-browser-frame">
          <div class="v44-browser-bar"><span></span><span></span><span></span><em><?= e($template['slug']) ?></em></div>
          <iframe data-v44-preview-frame src="<?= e($builderPreviewUrl) ?>" title="Canvas template <?= e($template['name']) ?>"></iframe>
        </div>
      </div>
    </main>

    <aside class="true-builder-inspector">
      <div class="builder-pane-head"><strong>Pengaturan</strong><small data-v44-selected-label>Pilih komponen</small></div>
      <div class="v44-inspector-empty" data-v44-inspector-empty>Pilih komponen pada canvas.</div>
      <div class="v44-inspector-body" data-v44-inspector-body hidden>
        <div class="v44-selected-actions">
          <label class="v44-visibility"><input type="checkbox" data-v44-visible> Tampil</label>
          <button type="button" data-v491-move-up title="Naik">Naik</button>
          <button type="button" data-v491-move-down title="Turun">Turun</button>
          <button type="button" data-v44-duplicate>Duplikat</button>
          <button type="button" class="danger" data-v44-delete>Hapus</button>
        </div>

        <div class="v44-tabs" role="tablist">
          <button type="button" class="is-active" data-v44-tab="content">Konten</button>
          <button type="button" data-v44-tab="element">Elemen</button>
          <button type="button" data-v44-tab="photo">Foto</button>
          <button type="button" data-v44-tab="design">Desain</button>
          <button type="button" data-v44-tab="decoration">Ornamen</button>
          <button type="button" data-v44-tab="animation">Animasi</button>
          <button type="button" data-v44-tab="wedding">Template</button>
        </div>

        <div class="v44-tab-panel is-active" data-v44-panel="content">
          <div class="template-token-row" aria-label="Placeholder template">
            <button type="button" data-template-token="{judul_acara}">Judul acara</button>
            <button type="button" data-template-token="{nama_utama}">Nama utama</button>
            <button type="button" data-template-token="{nama_pendamping}">Pendamping</button>
          </div>
          <label data-v44-field-wrap="title">Judul<input type="text" data-v44-content-field="title"></label>
          <label data-v44-field-wrap="subtitle">Subjudul<input type="text" data-v44-content-field="subtitle"></label>
          <label data-v44-field-wrap="body">Isi<textarea rows="6" data-v44-content-field="body"></textarea><small class="field-help" data-v44-story-help hidden>Satu item per baris. Gunakan format Judul|Deskripsi.</small></label>
          <label data-v44-field-wrap="button_label">Teks tombol<input type="text" data-v44-content-field="button_label"></label>
          <label data-v44-field-wrap="button_url">Link tombol<input type="url" data-v44-content-field="button_url" placeholder="https://..."></label>
        </div>

        <div class="v44-tab-panel" data-v44-panel="design">
          <div class="v44-field-pair"><label>Background<input type="color" data-v44-style-field="backgroundColor"></label><label>Warna teks<input type="color" data-v44-style-field="textColor"></label></div>
          <label>Warna aksen<input type="color" data-v44-style-field="accentColor"></label>
          <div class="v50-background-control"><div class="v50-background-preview" data-v50-background-preview><span>Tanpa gambar</span></div><div><button class="btn btn-small btn-outline" type="button" data-v50-open-media-panel>Pilih gambar</button><button class="btn btn-small btn-outline" type="button" data-v50-clear-background>Hapus</button></div></div>
          @include('shared.builder-cover-media-controls')
          <details class="v50-url-panel"><summary>URL gambar</summary><label>Background<input type="url" data-v44-style-field="backgroundImage" placeholder="https://..."></label></details>
          <label>Overlay <output data-v44-overlay-output></output><input type="range" min="0" max="0.9" step="0.05" data-v44-style-field="overlay"></label>
          <label>Tinggi minimum <output data-v452-output-for="minHeight" data-suffix="px"></output><input type="range" min="120" max="1400" step="10" data-v44-style-field="minHeight"></label>
          <div class="v44-field-pair"><label>Ruang atas<input type="number" min="0" max="240" data-v44-style-field="paddingTop"></label><label>Ruang bawah<input type="number" min="0" max="240" data-v44-style-field="paddingBottom"></label></div>
          <label>Perataan<select data-v44-style-field="alignment"><option value="left">Kiri</option><option value="center">Tengah</option><option value="right">Kanan</option></select></label>
          <details class="v452-typography-panel" open><summary>Pilihan font</summary><div class="v452-typography-fields">
            <label>Font komponen<select data-v44-style-field="fontFamily"><option value="inherit">Mengikuti tema</option><?php foreach ((array)config('invitation-builder.font_families', []) as $fontKey => $font): ?><option value="<?= e($fontKey) ?>" style="font-family:<?= e($font['stack'] ?? 'inherit') ?>"><?= e($font['label'] ?? $fontKey) ?></option><?php endforeach; ?></select></label>
            <label>Font judul<select data-v44-style-field="titleFontFamily"><option value="inherit">Mengikuti tema</option><?php foreach ((array)config('invitation-builder.font_families', []) as $fontKey => $font): ?><option value="<?= e($fontKey) ?>" style="font-family:<?= e($font['stack'] ?? 'inherit') ?>"><?= e($font['label'] ?? $fontKey) ?></option><?php endforeach; ?></select></label>
            <label>Font subjudul<select data-v44-style-field="subtitleFontFamily"><option value="inherit">Mengikuti tema</option><?php foreach ((array)config('invitation-builder.font_families', []) as $fontKey => $font): ?><option value="<?= e($fontKey) ?>" style="font-family:<?= e($font['stack'] ?? 'inherit') ?>"><?= e($font['label'] ?? $fontKey) ?></option><?php endforeach; ?></select></label>
            <label>Font isi<select data-v44-style-field="bodyFontFamily"><option value="inherit">Mengikuti tema</option><?php foreach ((array)config('invitation-builder.font_families', []) as $fontKey => $font): ?><option value="<?= e($fontKey) ?>" style="font-family:<?= e($font['stack'] ?? 'inherit') ?>"><?= e($font['label'] ?? $fontKey) ?></option><?php endforeach; ?></select></label>
          </div></details>
          <details class="v452-typography-panel" open><summary>Tipografi</summary><div class="v452-typography-fields">
            <label>Ukuran judul <output data-v452-output-for="titleSize" data-suffix="px"></output><input type="range" min="18" max="120" data-v44-style-field="titleSize"></label>
            <label>Ukuran subjudul <output data-v452-output-for="subtitleSize" data-suffix="px"></output><input type="range" min="10" max="72" data-v44-style-field="subtitleSize"></label>
            <label>Ukuran isi <output data-v452-output-for="bodySize" data-suffix="px"></output><input type="range" min="10" max="40" data-v44-style-field="bodySize"></label>
            <button class="btn btn-small btn-outline" type="button" data-v47-apply-typography-all>Terapkan tipografi ke semua</button>
          </div></details>
          <details class="v452-typography-panel" open><summary>Border</summary><div class="v452-typography-fields">
            <label>Gaya<select data-v44-style-field="borderStyle"><option value="none">Tanpa border</option><option value="line">Garis</option><option value="double">Ganda</option><option value="dashed">Putus-putus</option><option value="corners">Sudut dekoratif</option></select></label>
            <div class="v44-field-pair"><label>Warna<input type="color" data-v44-style-field="borderColor"></label><label>Ketebalan<input type="number" min="1" max="12" data-v44-style-field="borderWidth"></label></div>
            <div class="v44-field-pair"><label>Radius<input type="number" min="0" max="80" data-v44-style-field="borderRadius"></label><label>Jarak<input type="number" min="0" max="60" data-v44-style-field="borderInset"></label></div>
            <label>Animasi border<select data-v44-style-field="borderAnimation"><option value="none">Diam</option><option value="pulse">Pulse</option><option value="glow">Glow</option><option value="trace">Trace</option><option value="breathe">Breathe</option></select></label>
          </div></details>
          <button class="btn btn-small btn-outline" type="button" data-v44-reset-style>Reset desain komponen</button>
        </div>

        @include('shared.builder-element-inspector')

        @include('shared.builder-photo-inspector')

        @include('shared.builder-decoration-inspector')

        <div class="v44-tab-panel" data-v44-panel="animation">
          <div class="v50-animation-grid">
            <?php foreach (['none'=>'Tanpa animasi','fade-up'=>'Fade naik','fade-down'=>'Fade turun','fade-left'=>'Fade kiri','fade-right'=>'Fade kanan','zoom-in'=>'Zoom masuk','slide-left'=>'Geser kiri','slide-right'=>'Geser kanan','flip-up'=>'Flip naik','rotate-in'=>'Putar masuk','blur-in'=>'Blur masuk','bounce-in'=>'Bounce masuk'] as $animationValue => $animationLabel): ?>
              <button type="button" data-v50-animation="<?= e($animationValue) ?>"><i aria-hidden="true"></i><span><?= e($animationLabel) ?></span></button>
            <?php endforeach; ?>
          </div>
          @include('shared.builder-cinematic-inspector')
          <button class="btn btn-outline full" type="button" data-v50-preview-animation>Preview animasi dasar</button>
        </div>

        <div class="v44-tab-panel template-meta-panel" data-v44-panel="wedding">
          <label>Nama template<input type="text" data-v44-basic="name"></label>
          <label>Slug<input type="text" data-v44-basic="slug"></label>
          <label>Jenis undangan<select data-v44-basic="event_type"><?php foreach ($invitationTypes as $typeKey => $type): ?><option value="<?= e($typeKey) ?>"><?= e($type['label']) ?></option><?php endforeach; ?></select></label>
          <label>Kategori desain<input type="text" data-v44-basic="category" placeholder="modern, floral, formal"></label>
          <label>Deskripsi<textarea rows="4" data-v44-basic="description"></textarea></label>
          <label>Tema warna<select data-v44-basic="theme_id"><option value="0">Tanpa tema</option><?php foreach ($themes as $theme): ?><option value="<?= e($theme['id']) ?>"><?= e($theme['name']) ?></option><?php endforeach; ?></select></label>
          <div class="v44-field-pair"><label>Warna utama<input type="color" data-v44-basic="primary_color"></label><label>Warna latar<input type="color" data-v44-basic="secondary_color"></label></div>
          <label>Gambar katalog<input type="url" data-v44-basic="preview_image" placeholder="https://..."></label>
          <div class="v44-field-pair"><label>Akses<select data-v44-basic="is_premium"><option value="0">Gratis</option><option value="1">Premium</option></select></label><label>Urutan<input type="number" data-v44-basic="sort_order"></label></div>
          <label>Status katalog<select data-v44-basic="status"><option value="inactive">Draft</option><option value="active">Terbit</option></select></label>
        </div>
      </div>
    </aside>
  </div>
</section>
<?php dashboard_footer(); ?>
