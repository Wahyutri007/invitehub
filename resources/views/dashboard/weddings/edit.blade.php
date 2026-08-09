<?php
dashboard_header('Editor Undangan');
render_admin_assist_notice($wedding, $user);
?>
<script>document.documentElement.classList.add('visual-builder-page');</script>
<section class="true-builder-shell" data-true-builder>
  <script type="application/json" data-builder-initial><?= json_encode($initialPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

  <header class="true-builder-toolbar">
    <div class="true-builder-title">
      <a class="builder-back-link" href="<?= e(base_url('dashboard/weddings/index.php')) ?>" title="Kembali ke daftar undangan">Kembali</a>
      <div><p class="eyebrow">Editor Undangan</p><h2><?= e($wedding['title']) ?></h2></div>
    </div>
    <div class="true-builder-actions">
      <span class="builder-save-indicator" data-v44-save-state aria-live="polite"><i></i><span>Semua perubahan tersimpan</span></span>
      <div class="builder-history-actions" aria-label="Riwayat perubahan">
        <button class="builder-tool-button" type="button" data-v44-undo title="Undo">Undo</button>
        <button class="builder-tool-button" type="button" data-v44-redo title="Redo">Redo</button>
      </div>
      <button class="btn btn-primary" type="button" data-v44-save>Simpan</button>
      <button class="btn btn-outline" type="button" data-v461-open-preview>Preview</button>
      <a class="btn btn-outline" href="<?= e(base_url('dashboard/weddings/share.php?id=' . $id)) ?>">Publikasi</a>
      <details class="builder-more-menu">
        <summary>Menu</summary>
        <nav>
          <a href="<?= e(base_url('dashboard/templates.php?wedding_id=' . $id)) ?>">Template</a>
          <a href="<?= e(base_url('dashboard/weddings/media.php?id=' . $id)) ?>">Media Manager</a>
          <a href="<?= e(base_url('dashboard/guests.php?wedding_id=' . $id)) ?>">Tamu</a>
          <a href="<?= e(base_url('dashboard/responses.php?wedding_id=' . $id)) ?>">RSVP</a>
        </nav>
      </details>
    </div>
  </header>
  <div class="true-builder-grid">
    <aside class="true-builder-palette">
      <div class="builder-sidebar-tabs" role="tablist" aria-label="Panel aset">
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
              <span class="v52-palette-preview v52-renderer-<?= e($definition['renderer'] ?? 'content') ?>"><small><?= e($definition['icon']) ?></small><strong><?= e($definition['title']) ?></strong><i></i><i></i><i></i></span><div><strong><?= e($definition['label']) ?></strong><small><?= e($definition['description']) ?></small></div>
            </button>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="builder-sidebar-panel" data-v50-sidebar-panel="media">
        <form class="v50-media-uploader" data-v50-media-upload enctype="multipart/form-data">
          <label class="v50-media-drop" data-v50-media-upload-drop>
            <input type="file" accept="image/jpeg,image/png,image/webp" multiple data-v50-media-file>
            <strong>Upload gambar</strong>
            <span>JPG, PNG, atau WebP</span>
          </label>
          <div class="v50-upload-status" data-v50-upload-status aria-live="polite"></div>
        </form>
        <div class="v50-media-search"><input type="search" placeholder="Cari gambar" data-v50-media-search></div>
        <div class="v50-media-library" data-v50-media-library>
          <?php if (!$mediaImages): ?><div class="v50-media-empty" data-v50-media-empty>Belum ada gambar.</div><?php endif; ?>
          <?php foreach ($mediaImages as $asset): ?>
            <article class="v50-media-item" draggable="true" data-v50-media-item data-media-url="<?= e($asset['url']) ?>" data-media-name="<?= e($asset['original_name']) ?>">
              <button type="button" class="v50-media-thumb" data-v50-use-media title="Gunakan sebagai background block">
                <img src="<?= e($asset['url']) ?>" alt="<?= e($asset['original_name']) ?>" loading="lazy">
              </button>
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
       <div><strong>Canvas Undangan</strong><small data-v50-canvas-selection>Mobile preview</small></div>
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
      <div class="v44-layer-strip" data-v44-layers aria-label="Urutan block"></div>

      <div class="v44-canvas-stage device-mobile" data-v44-stage>
        <div class="v50-canvas-drop-overlay" data-v50-canvas-drop><strong data-v50-canvas-drop-title>Lepas di canvas</strong><span data-v50-canvas-drop-subtitle></span></div>
        <div class="v44-browser-frame">
          <div class="v44-browser-bar"><span></span><span></span><span></span><em><?= e($wedding['slug']) ?></em></div>
          <iframe data-v44-preview-frame src="<?= e($builderPreviewUrl) ?>" title="Canvas visual <?= e($wedding['title']) ?>"></iframe>
        </div>
      </div>

    </main>

    <aside class="true-builder-inspector">
      <div class="builder-pane-head"><strong>Inspector</strong><small data-v44-selected-label>Pilih block pada canvas</small></div>
      <div class="v44-inspector-empty" data-v44-inspector-empty>Klik block di preview atau layer untuk membuka pengaturannya.</div>
      <div class="v44-inspector-body" data-v44-inspector-body hidden>
        <div class="v44-selected-actions">
          <label class="v44-visibility"><input type="checkbox" data-v44-visible> Tampilkan</label>
          <button type="button" data-v491-move-up title="Pindahkan block ke atas">↑ Naik</button>
          <button type="button" data-v491-move-down title="Pindahkan block ke bawah">↓ Turun</button>
          <button type="button" data-v44-duplicate>Duplikasi</button>
          <button type="button" class="danger" data-v44-delete>Hapus</button>
        </div>

        <div class="v44-tabs" role="tablist">
          <button type="button" class="is-active" data-v44-tab="content">Konten</button>
          <button type="button" data-v44-tab="element">Elemen</button>
          <button type="button" data-v44-tab="photo">Foto</button>
          <button type="button" data-v44-tab="design">Desain</button>
          <button type="button" data-v44-tab="decoration">Ornamen</button>
          <button type="button" data-v44-tab="animation">Animasi</button>
          <button type="button" data-v44-tab="wedding">Undangan</button>
        </div>

        <div class="v44-tab-panel is-active" data-v44-panel="content">
          <label data-v44-field-wrap="title">Judul<input type="text" data-v44-content-field="title"></label>
          <label data-v44-field-wrap="subtitle">Subjudul<input type="text" data-v44-content-field="subtitle"></label>
          <label data-v44-field-wrap="body">Isi / Deskripsi<textarea rows="6" data-v44-content-field="body"></textarea><small class="field-help" data-v44-story-help hidden>Untuk Love Story: tulis satu tahap per baris dengan format Judul|Deskripsi.</small></label>
          <label data-v44-field-wrap="button_label">Teks tombol<input type="text" data-v44-content-field="button_label"></label>
          <label data-v44-field-wrap="button_url">Link tombol<input type="url" data-v44-content-field="button_url" placeholder="https://..."></label>
        </div>

        <div class="v44-tab-panel" data-v44-panel="design">
          <div class="v44-field-pair"><label>Background<input type="color" data-v44-style-field="backgroundColor"></label><label>Warna teks<input type="color" data-v44-style-field="textColor"></label></div>
          <label>Warna aksen<input type="color" data-v44-style-field="accentColor"></label>
          <div class="v50-background-control">
            <div class="v50-background-preview" data-v50-background-preview><span>Tanpa gambar</span></div>
            <div><button class="btn btn-small btn-outline" type="button" data-v50-open-media-panel>Pilih gambar</button><button class="btn btn-small btn-outline" type="button" data-v50-clear-background>Hapus gambar</button></div>
          </div>
          @include('shared.builder-cover-media-controls')
          <details class="v50-url-panel"><summary>URL gambar</summary><label>Background image URL<input type="url" data-v44-style-field="backgroundImage" placeholder="https://..."></label></details>
          <label>Overlay<input type="range" min="0" max="0.9" step="0.05" data-v44-style-field="overlay"><output data-v44-overlay-output></output></label>
          <label>Perataan block<select data-v44-style-field="alignment"><option value="left">Kiri</option><option value="center">Tengah</option><option value="right">Kanan</option></select></label>
          <details class="v452-typography-panel v47-layout-panel">
            <summary>Layout &amp; Perataan Presisi</summary>
            <div class="v452-typography-fields">
              <div class="v47-preset-grid" aria-label="Preset layout">
                <button type="button" data-v47-preset="centered">Centered Elegant</button>
                <button type="button" data-v47-preset="editorial">Left Editorial</button>
                <button type="button" data-v47-preset="compact">Compact Mobile</button>
                <button type="button" data-v47-preset="luxury">Spacious Luxury</button>
                <button type="button" data-v47-preset="syari">Syar'i Calm</button>
              </div>
              <div class="v452-type-group">
                <strong>Perataan tiap elemen</strong>
                <div class="v47-triple-grid">
                  <label>Judul<select data-v44-style-field="titleAlignment"><option value="left">Kiri</option><option value="center">Tengah</option><option value="right">Kanan</option></select></label>
                  <label>Subjudul<select data-v44-style-field="subtitleAlignment"><option value="left">Kiri</option><option value="center">Tengah</option><option value="right">Kanan</option></select></label>
                  <label>Isi<select data-v44-style-field="bodyAlignment"><option value="left">Kiri</option><option value="center">Tengah</option><option value="right">Kanan</option></select></label>
                </div>
              </div>
              <div class="v452-type-group">
                <strong>Lebar maksimum konten</strong>
                <label>Judul <output data-v452-output-for="titleMaxWidth" data-suffix="px"></output><input type="range" min="240" max="1400" step="10" data-v44-style-field="titleMaxWidth"></label>
                <label>Subjudul <output data-v452-output-for="subtitleMaxWidth" data-suffix="px"></output><input type="range" min="240" max="1400" step="10" data-v44-style-field="subtitleMaxWidth"></label>
                <label>Isi <output data-v452-output-for="bodyMaxWidth" data-suffix="px"></output><input type="range" min="240" max="1400" step="10" data-v44-style-field="bodyMaxWidth"></label>
              </div>
              <small class="field-help">Perataan subjudul sekarang independen dan memakai kotak konten simetris, sehingga posisi di canvas dan preview publik tetap presisi.</small>
            </div>
          </details>
          <details class="v452-typography-panel">
            <summary>Typography</summary>
            <div class="v452-typography-fields">
              <label>Font dasar block<select data-v44-style-field="fontFamily"><option value="inherit">Mengikuti tema</option><?php foreach ((array)config('invitation-builder.font_families', []) as $fontKey => $font): ?><option value="<?= e($fontKey) ?>" style="font-family:<?= e($font['stack'] ?? 'inherit') ?>"><?= e($font['label'] ?? $fontKey) ?></option><?php endforeach; ?></select></label>
              <label>Font judul<select data-v44-style-field="titleFontFamily"><option value="inherit">Mengikuti tema</option><?php foreach ((array)config('invitation-builder.font_families', []) as $fontKey => $font): ?><option value="<?= e($fontKey) ?>" style="font-family:<?= e($font['stack'] ?? 'inherit') ?>"><?= e($font['label'] ?? $fontKey) ?></option><?php endforeach; ?></select></label>
              <label>Font subjudul<select data-v44-style-field="subtitleFontFamily"><option value="inherit">Mengikuti tema</option><?php foreach ((array)config('invitation-builder.font_families', []) as $fontKey => $font): ?><option value="<?= e($fontKey) ?>" style="font-family:<?= e($font['stack'] ?? 'inherit') ?>"><?= e($font['label'] ?? $fontKey) ?></option><?php endforeach; ?></select></label>
              <label>Font isi<select data-v44-style-field="bodyFontFamily"><option value="inherit">Mengikuti tema</option><?php foreach ((array)config('invitation-builder.font_families', []) as $fontKey => $font): ?><option value="<?= e($fontKey) ?>" style="font-family:<?= e($font['stack'] ?? 'inherit') ?>"><?= e($font['label'] ?? $fontKey) ?></option><?php endforeach; ?></select></label>

              <div class="v452-type-group">
                <strong>Judul</strong>
                <label>Ukuran <output data-v452-output-for="titleSize" data-suffix="px"></output><input type="range" min="18" max="120" step="1" data-v44-style-field="titleSize"></label>
                <div class="v44-field-pair"><label>Ketebalan<select data-v44-style-field="titleWeight"><option value="300">Light</option><option value="400">Regular</option><option value="500">Medium</option><option value="600">Semi Bold</option><option value="700">Bold</option><option value="800">Extra Bold</option><option value="900">Black</option></select></label><label>Transform<select data-v44-style-field="titleTransform"><option value="none">Normal</option><option value="uppercase">HURUF BESAR</option><option value="lowercase">huruf kecil</option><option value="capitalize">Kapital Awal</option></select></label></div>
                <div class="v44-field-pair"><label>Line height <output data-v452-output-for="titleLineHeight"></output><input type="range" min="0.8" max="2.4" step="0.05" data-v44-style-field="titleLineHeight"></label><label>Letter spacing <output data-v452-output-for="titleLetterSpacing" data-suffix="px"></output><input type="range" min="-4" max="20" step="0.5" data-v44-style-field="titleLetterSpacing"></label></div>
              </div>

              <div class="v452-type-group">
                <strong>Subjudul</strong>
                <label>Ukuran <output data-v452-output-for="subtitleSize" data-suffix="px"></output><input type="range" min="10" max="72" step="1" data-v44-style-field="subtitleSize"></label>
                <div class="v44-field-pair"><label>Ketebalan<select data-v44-style-field="subtitleWeight"><option value="300">Light</option><option value="400">Regular</option><option value="500">Medium</option><option value="600">Semi Bold</option><option value="700">Bold</option><option value="800">Extra Bold</option></select></label><label>Line height <output data-v452-output-for="subtitleLineHeight"></output><input type="range" min="0.8" max="2.4" step="0.05" data-v44-style-field="subtitleLineHeight"></label></div>
                <label>Letter spacing <output data-v452-output-for="subtitleLetterSpacing" data-suffix="px"></output><input type="range" min="-4" max="20" step="0.5" data-v44-style-field="subtitleLetterSpacing"></label>
              </div>

              <div class="v452-type-group">
                <strong>Isi / deskripsi</strong>
                <label>Ukuran <output data-v452-output-for="bodySize" data-suffix="px"></output><input type="range" min="10" max="40" step="1" data-v44-style-field="bodySize"></label>
                <div class="v44-field-pair"><label>Ketebalan<select data-v44-style-field="bodyWeight"><option value="300">Light</option><option value="400">Regular</option><option value="500">Medium</option><option value="600">Semi Bold</option><option value="700">Bold</option></select></label><label>Line height <output data-v452-output-for="bodyLineHeight"></output><input type="range" min="0.8" max="2.6" step="0.05" data-v44-style-field="bodyLineHeight"></label></div>
                <label>Letter spacing <output data-v452-output-for="bodyLetterSpacing" data-suffix="px"></output><input type="range" min="-2" max="12" step="0.25" data-v44-style-field="bodyLetterSpacing"></label>
              </div>
              <button class="btn btn-small btn-outline full" type="button" data-v47-apply-typography-all>Terapkan typography ke semua block</button>
              <small class="field-help">Semua pengaturan diterapkan langsung ke preview. Tampilan mobile tetap diberi batas aman agar tulisan tidak meluber.</small>
            </div>
          </details>
          <div class="v44-field-pair"><label>Jarak atas<input type="number" min="0" max="240" data-v44-style-field="paddingTop"></label><label>Jarak bawah<input type="number" min="0" max="240" data-v44-style-field="paddingBottom"></label></div>
          <details class="v452-typography-panel v52-border-panel" open>
            <summary>Border &amp; Ornamen Animasi</summary>
            <div class="v452-typography-fields">
              <div class="v44-field-pair"><label>Gaya border<select data-v44-style-field="borderStyle"><?php foreach ((array)config('invitation-builder.border_styles', []) as $value => $label): ?><option value="<?= e($value) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label><label>Warna border<input type="color" data-v44-style-field="borderColor"></label></div>
              <div class="v44-field-pair"><label>Ketebalan <output data-v452-output-for="borderWidth" data-suffix="px"></output><input type="range" min="1" max="12" step="1" data-v44-style-field="borderWidth"></label><label>Radius <output data-v452-output-for="borderRadius" data-suffix="px"></output><input type="range" min="0" max="80" step="1" data-v44-style-field="borderRadius"></label></div>
              <label>Jarak dari tepi <output data-v452-output-for="borderInset" data-suffix="px"></output><input type="range" min="0" max="60" step="1" data-v44-style-field="borderInset"></label>
              <label>Gerakan border<select data-v44-style-field="borderAnimation"><?php foreach ((array)config('invitation-builder.border_animations', []) as $value => $label): ?><option value="<?= e($value) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label>
              <small class="field-help">Border tampil langsung pada canvas dan hasil publik. Animasi otomatis diperlambat saat perangkat meminta reduced motion.</small>
            </div>
          </details>          <button class="btn btn-small btn-outline full" type="button" data-v44-reset-style>Reset desain block</button>
        </div>

        @include('shared.builder-element-inspector')

        @include('shared.builder-photo-inspector')

        @include('shared.builder-decoration-inspector')

        <div class="v44-tab-panel" data-v44-panel="animation">
          <div class="v50-animation-grid" data-v50-animation-grid>
            <?php foreach ([
              'none' => 'Tanpa animasi', 'fade-in' => 'Fade lembut', 'fade-up' => 'Fade naik', 'fade-down' => 'Fade turun',
              'fade-left' => 'Fade kiri', 'fade-right' => 'Fade kanan', 'zoom-in' => 'Zoom masuk',
              'zoom-out' => 'Zoom keluar', 'slide-left' => 'Geser kiri', 'slide-right' => 'Geser kanan',
              'flip-up' => 'Flip naik', 'rotate-in' => 'Putar masuk', 'blur-in' => 'Blur masuk',
              'bounce-in' => 'Bounce masuk',
            ] as $animationValue => $animationLabel): ?>
              <button type="button" data-v50-animation="<?= e($animationValue) ?>"><i aria-hidden="true"></i><span><?= e($animationLabel) ?></span></button>
            <?php endforeach; ?>
          </div>
          @include('shared.builder-cinematic-inspector')
          <button class="btn btn-outline full" type="button" data-v50-preview-animation>Preview animasi dasar</button>
        </div>

        <div class="v44-tab-panel" data-v44-panel="wedding">
          <label>Jenis undangan<select data-v44-basic="invitation_type"><?php foreach (invitation_type_catalog() as $typeKey => $type): ?><option value="<?= e($typeKey) ?>"><?= e($type['label']) ?></option><?php endforeach; ?></select></label>
          <label>Judul undangan<input type="text" data-v44-basic="title"></label>
          <div class="v44-field-pair"><label>Nama utama<input type="text" data-v44-basic="bride_name"></label><label>Panggilan<input type="text" data-v44-basic="bride_nickname"></label></div>
          <label>Keterangan utama<input type="text" data-v44-basic="bride_parent"></label>
          <div class="v44-field-pair"><label>Nama pendamping / instansi<input type="text" data-v44-basic="groom_name"></label><label>Panggilan<input type="text" data-v44-basic="groom_nickname"></label></div>
          <label>Keterangan pendamping<input type="text" data-v44-basic="groom_parent"></label>
          <label>Quote global<textarea rows="4" data-v44-basic="quote"></textarea></label>
          <label>URL cover<input type="url" data-v44-basic="cover_photo"></label>
          <label>Pilih cover dari Media<select data-v45-media-target="basic.cover_photo"><option value="">— Pilih gambar —</option><?php foreach ($mediaImages as $asset): ?><option value="<?= e($asset['url']) ?>"><?= e($asset['original_name']) ?></option><?php endforeach; ?></select></label>
          <div class="v48-syari-builder-callout">
            <strong>Starter Undangan Syar’i</strong>
            <p>Menyiapkan redaksi salam dan block adab, menggunakan gaya visual tenang, serta mengosongkan musik. Semua isi tetap dapat Anda edit bersama keluarga.</p>
            <button class="btn btn-small btn-outline full" type="button" data-v48-syari-starter>Terapkan Starter Syar’i</button>
            <small>Ini adalah preset desain dan redaksi, bukan penetapan hukum agama.</small>
          </div>
          <label>URL musik<input type="url" data-v44-basic="music_url"></label>
          @include('shared.builder-music-library')
          <label>Tema<select data-v44-basic="theme_id"><?php foreach ($themes as $theme): ?><option value="<?= e($theme['id']) ?>" <?= !empty($theme['is_premium']) && !$canPremiumThemes ? 'disabled' : '' ?>><?= e($theme['name']) ?><?= $theme['is_premium'] ? ($canPremiumThemes ? ' — Premium' : ' — Premium (Upgrade)') : '' ?></option><?php endforeach; ?></select></label>
          <label>Status<select data-v44-basic="status"><option value="draft">Draft</option><option value="published">Published</option><option value="archived">Archived</option></select></label>
          <p class="field-note">Slug: <strong><?= e($wedding['slug']) ?></strong>. Perubahan slug tetap tersedia melalui form pengaturan lanjutan di bawah.</p>
        </div>
      </div>
    </aside>
  </div>
</section>

<section class="panel v44-management-panel">
  <div class="panel-head"><div><h2>Pengaturan lanjutan</h2><p>Kelola slug, data acara, galeri, dan amplop digital. Canvas akan menggunakan data terbaru setelah halaman dimuat ulang.</p></div><?php if ($isPublished): ?><a class="btn btn-outline" target="_blank" href="<?= e($publicUrl) ?>">Buka Link Publik</a><?php endif; ?></div>
  <details class="v44-manager" id="pengaturan-lanjutan">
    <summary>Data dasar & custom slug</summary>
    <form method="post" class="form-grid v44-manager-content">
      <?= app_csrf_field() ?><input type="hidden" name="action" value="update_basic">
      <label>Jenis Undangan<select name="invitation_type"><?php foreach (invitation_type_catalog() as $typeKey => $type): ?><option value="<?= e($typeKey) ?>" <?= (($wedding['invitation_type'] ?? 'wedding') === $typeKey) ? 'selected' : '' ?>><?= e($type['label']) ?></option><?php endforeach; ?></select></label><label>Judul<input type="text" name="title" value="<?= e($wedding['title']) ?>" required></label><label>Slug Link<input type="text" name="slug" value="<?= e($wedding['slug']) ?>" <?= (!is_super_admin($user) && empty($policyUser['allow_custom_slug'])) ? 'readonly' : '' ?> required><?php if (!is_super_admin($user) && empty($policyUser['allow_custom_slug'])): ?><small>Custom slug tidak tersedia pada paket Anda.</small><?php endif; ?></label>
      <?php $editTypeConfig = invitation_type_catalog()[normalize_invitation_type((string)($wedding['invitation_type'] ?? 'general'))]; ?>
      <label><?= e($editTypeConfig['primary_label'] ?? 'Nama utama') ?><input type="text" name="bride_name" value="<?= e($wedding['bride_name']) ?>" required></label><label>Nama singkat utama<input type="text" name="bride_nickname" value="<?= e($wedding['bride_nickname']) ?>"></label>
      <label class="span-2">Keterangan utama<input type="text" name="bride_parent" value="<?= e($wedding['bride_parent']) ?>"></label><label><?= e($editTypeConfig['secondary_label'] ?? 'Nama pendamping / instansi') ?><input type="text" name="groom_name" value="<?= e($wedding['groom_name']) ?>" <?= !empty($editTypeConfig['uses_secondary']) ? 'required' : '' ?>></label><label>Nama singkat pendamping<input type="text" name="groom_nickname" value="<?= e($wedding['groom_nickname']) ?>"></label>
      <label class="span-2">Keterangan Pendamping<input type="text" name="groom_parent" value="<?= e($wedding['groom_parent']) ?>"></label><label>Tema<select name="theme_id"><?php foreach ($themes as $theme): ?><option value="<?= e($theme['id']) ?>" <?= (int)$wedding['theme_id'] === (int)$theme['id'] ? 'selected' : '' ?> <?= !empty($theme['is_premium']) && !$canPremiumThemes ? 'disabled' : '' ?>><?= e($theme['name']) ?><?= !empty($theme['is_premium']) ? ($canPremiumThemes ? ' — Premium' : ' — Premium (Upgrade)') : '' ?></option><?php endforeach; ?></select></label><label>Status<select name="status"><option value="draft" <?= $wedding['status']==='draft'?'selected':'' ?>>Draft</option><option value="published" <?= $wedding['status']==='published'?'selected':'' ?>>Published</option><option value="archived" <?= $wedding['status']==='archived'?'selected':'' ?>>Archived</option></select></label>
      <label class="span-2">Quote<textarea name="quote" rows="3"><?= e($wedding['quote']) ?></textarea></label><label class="span-2">URL Cover<input type="url" name="cover_photo" value="<?= e($wedding['cover_photo']) ?>"></label><label class="span-2">URL Musik<input type="url" name="music_url" value="<?= e($wedding['music_url']) ?>"></label><div class="form-actions span-2"><button class="btn btn-primary" type="submit">Simpan pengaturan lanjutan</button></div>
    </form>
  </details>

  <details class="v44-manager" id="data-acara">
    <summary>Data jadwal acara</summary>
    <div class="two-col v44-manager-content">
      <?php $eventLabels = ($wedding['invitation_type'] ?? 'wedding') === 'wedding' ? ['akad'=>'Akad Nikah','resepsi'=>'Resepsi'] : ['akad'=>'Acara Utama','resepsi'=>'Acara Lanjutan']; foreach ($eventLabels as $type=>$label): $ev = $events[$type] ?? []; ?>
        <form method="post" class="mini-form card-soft"><?= app_csrf_field() ?><input type="hidden" name="action" value="save_event"><input type="hidden" name="event_type" value="<?= e($type) ?>"><h3><?= e($label) ?></h3><label>Judul<input type="text" name="event_title" value="<?= e($ev['title'] ?? $label) ?>" required></label><label>Tanggal<input type="date" name="event_date" value="<?= e($ev['event_date'] ?? date('Y-m-d')) ?>" required></label><label>Waktu<input type="text" name="event_time" value="<?= e($ev['event_time'] ?? '09.00 WITA - selesai') ?>" required></label><label>Tempat<input type="text" name="venue" value="<?= e($ev['venue'] ?? '') ?>" required></label><label>Alamat<textarea name="address" rows="3"><?= e($ev['address'] ?? '') ?></textarea></label><label>Google Maps URL<input type="url" name="map_url" value="<?= e($ev['map_url'] ?? '') ?>"></label><button class="btn btn-primary" type="submit">Simpan <?= e($label) ?></button></form>
      <?php endforeach; ?>
    </div>
  </details>

  <details class="v44-manager" id="media-galeri">
    <summary>Media & galeri (<?= count($gallery) ?> foto)</summary>
    <div class="v44-manager-content media-manager-callout"><div><strong>Upload langsung, optimasi gambar, musik, dan urutan galeri sekarang dikelola melalui Media Manager v4.5.</strong><p>URL eksternal lama tetap didukung. Media baru dapat dipilih langsung dari Inspector.</p></div><a class="btn btn-primary" href="<?= e(base_url('dashboard/weddings/media.php?id=' . $id)) ?>">Buka Media Manager</a></div>
  </details>

  <details class="v44-manager" id="amplop-digital">
    <summary>Gift & hadiah digital (<?= count($gifts) ?> tujuan)</summary>
    <div class="v44-manager-content gift-manager-v66">
      <div class="manager-intro"><strong>Sediakan beberapa cara mengirim hadiah</strong><p>Tambahkan rekening, e-wallet, QRIS, atau alamat pengiriman. Konfirmasi tamu masuk ke Response Center.</p></div>
      <form method="post" class="form-grid compact gift-destination-form"><?= app_csrf_field() ?><input type="hidden" name="action" value="add_gift">
        <label>Jenis tujuan<select name="gift_type"><option value="bank">Rekening bank</option><option value="ewallet">E-wallet</option><option value="qris">QRIS</option><option value="address">Alamat kirim hadiah</option></select></label>
        <label>Bank / penyedia<input type="text" name="bank_name" placeholder="BCA, GoPay, QRIS, atau Kurir"></label>
        <label>Nomor tujuan<input type="text" name="account_number" placeholder="Nomor rekening / telepon"></label>
        <label>Nama penerima<input type="text" name="account_name"></label>
        <label class="full">Instruksi<textarea name="instructions" rows="3" placeholder="Berita transfer atau petunjuk pengiriman"></textarea></label>
        <label class="full">URL gambar QR<input type="url" name="qr_image" placeholder="https://..."></label>
        <label class="full">Alamat pengiriman<textarea name="delivery_address" rows="3" placeholder="Isi jika menerima hadiah fisik"></textarea></label>
        <label>Urutan<input type="number" name="sort_order" value="0"></label>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Tambah Tujuan Hadiah</button></div>
      </form>
      <div class="gift-list gift-destination-list"><?php foreach ($gifts as $gift): ?><article>
        <span class="gift-type-badge"><?= e(strtoupper((string)($gift['gift_type'] ?? 'bank'))) ?></span><strong><?= e($gift['bank_name']) ?></strong>
        <?php if (($gift['account_number'] ?? '-') !== '-'): ?><span><?= e($gift['account_number']) ?></span><?php endif; ?><small><?= e($gift['account_name']) ?></small>
        <?php if (!empty($gift['delivery_address'])): ?><p><?= nl2br(e($gift['delivery_address'])) ?></p><?php endif; ?>
        <form method="post"><?= app_csrf_field() ?><input type="hidden" name="action" value="delete_gift"><input type="hidden" name="gift_id" value="<?= e($gift['id']) ?>"><button class="btn btn-small btn-danger" type="submit">Hapus</button></form>
      </article><?php endforeach; ?></div>
    </div>
  </details>
</section>
<?php dashboard_footer(); ?>
