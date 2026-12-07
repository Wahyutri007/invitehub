<details class="nusantara-generator" open>
  <summary>Studio Nusantara · 38 provinsi</summary>
  <p>Pilih inspirasi daerah dan susun undangan otomatis. Semua komponen tetap bisa diedit.</p>
  <script type="application/json" data-nusantara-themes><?= json_encode(\App\Support\NusantaraThemes::all(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
  <label>Provinsi<select data-nusantara-province>
    <?php foreach (\App\Support\NusantaraThemes::all() as $regionalTheme): ?>
      <option value="<?= e($regionalTheme['id']) ?>"><?= e($regionalTheme['province']) ?></option>
    <?php endforeach; ?>
  </select></label>
  <img class="nusantara-scene-preview" data-nusantara-poster alt="Ilustrasi daerah" loading="lazy">
  <p data-nusantara-traditions></p>
  <div class="nusantara-layer-actions" aria-label="Tambahkan lapisan ke komponen terpilih">
    <button type="button" data-nusantara-layer="landmark">+ Bangunan / ikon daerah</button>
    <button type="button" data-nusantara-layer="clouds">+ Lapisan awan</button>
    <button type="button" data-nusantara-layer="foreground">+ Daun di depan</button>
  </div>
  <label>Teks adat pada cover<input type="text" maxlength="120" data-nusantara-tradition placeholder="Isi adat keluarga Anda"></label>
  <small>Inspirasi visual daerah; unggah ornamen adat keluarga melalui panel Ornamen.</small>
  <label>Warna utama<input type="color" data-nusantara-color value="#986f2e"></label>
  <label>Gerakan<select data-nusantara-motion><option value="cinematic">Sinematik · pemandangan berlapis</option><option value="soft">Lembut · transisi perlahan</option><option value="none">Tanpa animasi</option></select></label>
  <fieldset><legend>Komponen untuk generator</legend>
    <?php foreach ($blockDefinitions as $type => $definition): if (in_array($type, ['cover', 'footer'], true)) continue; ?>
      <label class="nusantara-component"><input type="checkbox" data-nusantara-component value="<?= e($type) ?>" <?= in_array($type, ['intro', 'couple', 'prayer', 'countdown', 'events', 'story', 'gallery', 'map', 'rsvp', 'gifts', 'comments'], true) ? 'checked' : '' ?>><?= e($definition['label']) ?></label>
    <?php endforeach; ?>
  </fieldset>
  <button type="button" class="btn btn-outline" data-nusantara-apply>Terapkan gaya ke undangan</button>
  <button type="button" class="btn btn-primary" data-nusantara-generate>Generate susunan komponen</button>
  <small>Generate menyusun ulang komponen sesuai pilihan. Isi komponen yang sudah ada dipertahankan. Gunakan Undo untuk mengembalikan.</small>
  <p role="status" aria-live="polite" data-nusantara-status></p>
</details>

