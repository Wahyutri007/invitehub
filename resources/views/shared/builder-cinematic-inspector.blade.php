<?php
$sectionMotionCatalog = $sectionMotionCatalog ?? builder_section_motion_catalog();
$motionPresets = builder_motion_presets();
$ambientEffects = builder_ambient_effects();
?>
<div class="v66-cinematic-inspector">
  <details open>
    <summary>Paket motion tema (sekali klik)</summary>
    <div class="v69-motion-presets">
      <p>Menerapkan efek ambient, loading, navigasi, motion tiap section, parallax, dan animasi ornamen sekaligus ke seluruh undangan.</p>
      <?php foreach ($motionPresets as $key => $preset): ?>
        <button class="v69-motion-preset" type="button"
          data-v69-motion-preset="<?= e($key) ?>"
          data-preset-ambient="<?= e($preset['ambientEffect']) ?>"
          data-preset-loader="<?= e($preset['loaderStyle']) ?>"
          data-preset-navigation="<?= e($preset['navigationStyle']) ?>"
          data-preset-music="<?= e($preset['musicStyle']) ?>"
          data-preset-motion="<?= e($preset['cinematicMotion']) ?>"
          data-preset-parallax="<?= e($preset['cinematicParallax']) ?>"
          data-preset-decoration="<?= e($preset['decoration']) ?>">
          <strong><?= e($preset['label']) ?></strong>
          <small><?= e($preset['hint']) ?></small>
        </button>
      <?php endforeach; ?>
    </div>
  </details>
  <details open>
    <summary>Motion saat section terlihat</summary>
    <div class="v66-cinematic-fields">
      <label>Preset<select data-v44-style-field="cinematicMotion">
        <?php foreach ($sectionMotionCatalog as $motion): ?><option value="<?= e($motion['id']) ?>" data-family="<?= e($motion['family']) ?>"><?= e(str_pad((string)$motion['number'], 2, '0', STR_PAD_LEFT) . ' - ' . $motion['name']) ?></option><?php endforeach; ?>
      </select></label>
      <label>Durasi<input type="range" min="0.25" max="4" step="0.05" data-v44-style-field="cinematicDuration"></label>
      <label>Jeda<input type="range" min="0" max="4" step="0.05" data-v44-style-field="cinematicDelay"></label>
      <label>Parallax<input type="range" min="0" max="40" step="1" data-v44-style-field="cinematicParallax"></label>
      <button class="btn btn-outline full" type="button" data-v66-preview-motion>Putar motion</button>
    </div>
  </details>
  <details>
    <summary>Pengalaman pembuka</summary>
    <div class="v66-cinematic-fields">
      <label>Loading<select data-v44-style-field="loaderStyle"><option value="none">Tanpa loading</option><option value="monogram">Monogram</option><option value="ring">Ring elegan</option><option value="curtain">Tirai terbuka</option><option value="shimmer">Kilau lembut</option><option value="petals">Kelopak bunga</option></select></label>
      <label>Teks loading<input type="text" maxlength="80" data-v44-style-field="loaderText"></label>
      <label>Durasi loading<input type="range" min="0.3" max="8" step="0.1" data-v44-style-field="loaderDuration"></label>
      <label>Navigasi bawah<select data-v44-style-field="navigationStyle"><option value="none">Tidak tampil</option><option value="dock">Dock lengkap</option><option value="minimal">Minimal</option></select></label>
      <label>Tombol musik<select data-v44-style-field="musicStyle"><option value="disc">Piringan</option><option value="pill">Pill</option><option value="minimal">Minimal</option></select></label>
      <label>Efek ambient<select data-v44-style-field="ambientEffect">
        <?php foreach ($ambientEffects as $value => $effect): ?><option value="<?= e($value) ?>"><?= e($effect['label']) ?></option><?php endforeach; ?>
      </select></label>
    </div>
  </details>
</div>
