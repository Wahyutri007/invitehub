<?php
$sectionMotionCatalog = $sectionMotionCatalog ?? builder_section_motion_catalog();
$motionPresets = builder_motion_presets();
$ambientEffects = builder_ambient_effects();
?>
<div class="v66-cinematic-inspector">
  @include('shared.builder-slide-transition-inspector')
  <details>
    <summary>Tema animasi sekali klik</summary>
    <div class="v69-motion-presets">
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
  <details>
    <summary>Gerak komponen saat muncul</summary>
    <div class="v66-cinematic-fields">
      <label>Gaya gerak<select data-v44-style-field="cinematicMotion"><option value="none">Tanpa animasi</option>
        <?php foreach ($sectionMotionCatalog as $motion): ?><option value="<?= e($motion['id']) ?>" data-family="<?= e($motion['family']) ?>"><?= e(str_pad((string)$motion['number'], 2, '0', STR_PAD_LEFT) . ' - ' . $motion['name']) ?></option><?php endforeach; ?>
      </select></label>
      <label>Lama gerak<input type="number" min="0.25" max="4" step="0.05" data-v44-style-field="cinematicDuration"></label>
      <label>Tunda mulai<input type="number" min="0" max="4" step="0.05" data-v44-style-field="cinematicDelay"></label>
      <label>Gerak latar<input type="number" min="0" max="40" step="1" data-v44-style-field="cinematicParallax"></label>
      <button class="btn btn-outline full" type="button" data-v66-preview-motion>Putar gerak</button>
    </div>
  </details>
  <details>
    <summary>Tampilan saat undangan dibuka</summary>
    <div class="v66-cinematic-fields">
      <label>Layar pembuka<select data-v44-style-field="loaderStyle"><option value="none">Tanpa layar pembuka</option><option value="monogram">Inisial nama</option><option value="ring">Lingkaran elegan</option><option value="curtain">Tirai terbuka</option><option value="shimmer">Kilau lembut</option><option value="petals">Kelopak bunga</option></select></label>
      <label>Tulisan pembuka<input type="text" maxlength="80" data-v44-style-field="loaderText"></label>
      <label>Lama pembuka<input type="number" min="0.3" max="8" step="0.1" data-v44-style-field="loaderDuration"></label>
      <label>Menu bawah<select data-v44-style-field="navigationStyle"><option value="none">Tidak tampil</option><option value="dock">Menu lengkap</option><option value="minimal">Menu sederhana</option></select></label>
      <label>Bentuk tombol musik<select data-v44-style-field="musicStyle"><option value="disc">Bulat</option><option value="pill">Memanjang</option><option value="minimal">Sederhana</option></select></label>
      <label>Hiasan bergerak<select data-v44-style-field="ambientEffect">
        <?php foreach ($ambientEffects as $value => $effect): ?><option value="<?= e($value) ?>"><?= e($effect['label']) ?></option><?php endforeach; ?>
      </select></label>
    </div>
  </details>
</div>
