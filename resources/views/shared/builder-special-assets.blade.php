<?php
$frameCatalog = $frameCatalog ?? builder_frame_catalog();
$openingCatalog = $openingCatalog ?? builder_opening_catalog();
$mediaOpenings = $mediaOpenings ?? [];
$openingMediaAssets = array_merge($mediaOpenings, array_slice($mediaImages ?? [], 0, 12));
?>
<div class="builder-sidebar-panel" data-v50-sidebar-panel="frames">
  <div class="v57-library-head">
    <div><strong>100 Bingkai</strong><small>Pilih bingkai untuk section aktif</small></div>
    <span class="v57-count"><?= count($frameCatalog) ?></span>
  </div>
  <form class="v57-direct-upload" data-v57-frame-upload enctype="multipart/form-data">
    <label><input type="file" accept="image/jpeg,image/png,image/webp" data-v57-frame-file><span>Upload bingkai sendiri</span></label>
    <small>Gunakan PNG/WebP transparan agar isi undangan tetap terlihat.</small>
    <div class="v57-direct-upload-status" data-v57-frame-status aria-live="polite"></div>
  </form>
  <div class="v57-asset-controls" data-v57-frame-controls>
    <label>Warna<input type="color" value="#b68b2d" data-v57-frame-field="color"></label>
    <label>Efek<select data-v57-frame-field="animation"><option value="none">Tanpa efek</option><option value="pulse">Pulse</option><option value="glow">Glow</option><option value="trace">Trace</option><option value="breathe">Breathe</option><option value="float">Float</option><option value="shimmer">Shimmer</option></select></label>
    <label>Ketebalan<input type="range" min="1" max="18" step="1" value="4" data-v57-frame-field="width"></label>
    <label>Jarak tepi<input type="range" min="0" max="80" step="1" value="12" data-v57-frame-field="inset"></label>
    <label>Sudut<input type="range" min="0" max="120" step="1" value="18" data-v57-frame-field="radius"></label>
    <label>Transparansi<input type="range" min="0.1" max="1" step="0.05" value="1" data-v57-frame-field="opacity"></label>
    <div class="v57-asset-actions"><button type="button" class="is-danger" data-v57-remove-frame>Hapus bingkai</button></div>
  </div>
  <div class="v57-catalog-tools"><input type="search" placeholder="Cari bingkai" data-v57-frame-search aria-label="Cari bingkai"></div>
  <div class="v57-catalog" data-v57-frame-library>
    <?php foreach ($frameCatalog as $frame): ?>
      <button class="v57-preset-card" type="button" data-v57-frame-preset="<?= e($frame['id']) ?>" data-frame-color="<?= e($frame['color']) ?>" data-frame-search-text="<?= e(strtolower($frame['name'] . ' ' . $frame['category_label'])) ?>" title="Terapkan <?= e($frame['name']) ?>">
        <span class="v57-frame-preview" data-v57-frame-preview data-frame-preset="<?= e($frame['id']) ?>" data-frame-color="<?= e($frame['color']) ?>"></span>
        <strong><?= e($frame['name']) ?></strong><small><?= e($frame['category_label']) ?></small>
      </button>
    <?php endforeach; ?>
  </div>
  <?php if ($mediaImages): ?><div class="v57-custom-assets">
    <?php foreach (array_slice($mediaImages, 0, 12) as $asset): ?><button type="button" class="v57-custom-asset" data-v57-custom-frame-url="<?= e($asset['url']) ?>" data-v57-custom-frame-name="<?= e($asset['original_name']) ?>"><img src="<?= e($asset['url']) ?>" alt=""><span><?= e($asset['original_name']) ?></span></button><?php endforeach; ?>
  </div><?php endif; ?>
</div>

<div class="builder-sidebar-panel" data-v50-sidebar-panel="openings">
  <div class="v57-library-head">
    <div><strong>100 Animasi Opening</strong><small>Diterapkan pada Cover Pembuka</small></div>
    <span class="v57-count"><?= count($openingCatalog) ?></span>
  </div>
  <form class="v57-direct-upload" data-v57-opening-upload enctype="multipart/form-data">
    <label><input type="file" accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm" data-v57-opening-file><span>Upload opening sendiri</span></label>
    <small>JPG, PNG, WebP, GIF, MP4, atau WebM.</small>
    <div class="v57-direct-upload-status" data-v57-opening-status aria-live="polite"></div>
  </form>
  <div class="v57-asset-controls" data-v57-opening-controls>
    <label>Durasi<input type="range" min="0.4" max="12" step="0.1" value="1.6" data-v57-opening-field="duration"></label>
    <label>Transparansi<input type="range" min="0.1" max="1" step="0.05" value="1" data-v57-opening-field="opacity"></label>
    <label class="is-wide">Mode media<select data-v57-opening-field="fit"><option value="cover">Penuhi layar</option><option value="contain">Tampilkan utuh</option></select></label>
    <div class="v57-asset-actions"><button type="button" data-v57-preview-opening>Preview</button><button type="button" class="is-danger" data-v57-remove-opening>Hapus opening</button></div>
  </div>
  <?php if ($openingMediaAssets): ?><div class="v57-custom-assets" data-v57-opening-assets>
    <?php foreach ($openingMediaAssets as $asset): ?>
      <?php $isVideo = str_starts_with((string)($asset['mime_type'] ?? ''), 'video/'); ?>
      <button type="button" class="v57-custom-asset" data-v57-custom-opening-url="<?= e($asset['url']) ?>" data-v57-custom-opening-name="<?= e($asset['original_name']) ?>" data-v57-custom-opening-type="<?= $isVideo ? 'video' : 'image' ?>">
        <?php if ($isVideo): ?><video src="<?= e($asset['url']) ?>" muted preload="metadata"></video><?php else: ?><img src="<?= e($asset['url']) ?>" alt=""><?php endif; ?><span><?= e($asset['original_name']) ?></span>
      </button>
    <?php endforeach; ?>
  </div><?php endif; ?>
  <div class="v57-catalog-tools"><input type="search" placeholder="Cari animasi opening" data-v57-opening-search aria-label="Cari animasi opening"></div>
  <div class="v57-catalog" data-v57-opening-library>
    <?php foreach ($openingCatalog as $opening): ?>
      <button class="v57-preset-card" type="button" data-v57-opening-preset="<?= e($opening['id']) ?>" data-opening-duration="<?= e($opening['duration']) ?>" data-opening-search-text="<?= e(strtolower($opening['name'] . ' ' . $opening['category_label'])) ?>" title="Terapkan <?= e($opening['name']) ?>">
        <span class="v57-opening-preview"><i class="v57-opening-number"><?= e(str_pad((string)$opening['number'], 2, '0', STR_PAD_LEFT)) ?></i></span>
        <strong><?= e($opening['name']) ?></strong><small><?= e($opening['category_label']) ?></small>
      </button>
    <?php endforeach; ?>
  </div>
</div>
