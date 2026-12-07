@php
  $activeAudio = safe_public_url((string)($wedding['music_url'] ?? ''), true);
  $musicOn = $activeAudio !== '' && ($meta['music_enabled'] ?? true);
  $initialMusicTab = $catalogAvailable ? 'online' : ($savedMusic ? 'saved' : 'upload');
@endphp
<link rel="stylesheet" href="{{ base_url('assets/css/invitation-music.css?v=1') }}">
<script src="{{ base_url('assets/js/invitation-music.js?v=1') }}" defer></script>
<section class="uw-panel uw-music" data-invitation-music data-catalog-url="{{ base_url('api/music-catalog.php') }}" data-wedding-id="{{ $id }}" data-hls-url="{{ base_url('assets/vendor/hls/hls.light.min.js') }}">
  <header><h2>Musik pengiring</h2><p>Pilih lagu untuk menemani tamu membaca undanganmu.</p></header>
  @if($caps['music'])
    <div class="uw-music-current">
      <div><small>Musik saat ini</small><strong>{{ $musicOn ? ($meta['music_selection']['title'] ?? 'Musik pilihanmu') : 'Belum ada musik aktif' }}</strong></div>
      @if($musicOn)<audio controls preload="none" src="{{ $activeAudio }}" aria-label="Dengarkan musik saat ini"></audio>@endif
      <form method="post" @unless($musicOn) hidden @endunless>{!! app_csrf_field() !!}<input type="hidden" name="action" value="music_clear"><button class="uw-button" type="submit">Lepas musik</button></form>
    </div>
    <div class="uw-music-tabs" role="tablist" aria-label="Sumber musik">
      @foreach(['saved' => 'Musik tersimpan', 'online' => 'Katalog online', 'upload' => 'Unggah lagu sendiri'] as $key => $label)
      <button type="button" role="tab" id="music-tab-{{ $key }}-{{ $id }}" aria-controls="music-panel-{{ $key }}-{{ $id }}" aria-selected="{{ $key === $initialMusicTab ? 'true' : 'false' }}" tabindex="{{ $key === $initialMusicTab ? '0' : '-1' }}" data-music-tab="{{ $key }}">{{ $label }}</button>
      @endforeach
    </div>
    <div role="tabpanel" id="music-panel-saved-{{ $id }}" aria-labelledby="music-tab-saved-{{ $id }}" data-music-panel="saved" @if($initialMusicTab !== 'saved') hidden @endif>
      @if($savedMusic)
      <label class="uw-music-search">Cari musik tersimpan<input type="search" placeholder="Cari judul lagu…" autocomplete="off" data-saved-search></label>
      <div class="uw-music-list">
        @foreach($savedMusic as $track)
        <article class="uw-music-track" data-saved-track data-title="{{ mb_strtolower($track['original_name']) }}">
          <div><strong>{{ pathinfo($track['original_name'], PATHINFO_FILENAME) }}</strong><small>{{ format_bytes((int)$track['file_size']) }}</small></div>
          <audio controls preload="none" src="{{ $track['url'] }}" aria-label="Dengarkan {{ $track['original_name'] }}"></audio>
          <form method="post">{!! app_csrf_field() !!}<input type="hidden" name="action" value="music_saved"><input type="hidden" name="asset_id" value="{{ $track['id'] }}"><button class="uw-button" type="submit">{{ $musicOn && $track['url'] === $activeAudio ? 'Pakai kembali' : 'Pakai lagu ini' }}</button></form>
        </article>
        @endforeach
      </div><p class="uw-music-empty" data-saved-empty hidden>Tidak ada lagu yang cocok. Coba kata lain.</p>
      @else
      <p class="uw-music-empty">Belum ada lagu tersimpan untuk undangan ini. Unggah lagu sendiri untuk mulai memilih.</p>
      @endif
    </div>
    <div role="tabpanel" id="music-panel-online-{{ $id }}" aria-labelledby="music-tab-online-{{ $id }}" data-music-panel="online" @if($initialMusicTab !== 'online') hidden @endif>
      @if($catalogAvailable)
      <form class="uw-music-search" data-online-search><label>Cari musik<input type="search" name="q" maxlength="120" placeholder="Piano romantis, akustik, instrumental…" autocomplete="off"></label><button class="uw-button" type="submit">Cari lagu</button></form>
      <p class="uw-music-note">Dengarkan contohnya, lalu pilih lagu untuk undanganmu.</p>
      <div class="uw-music-preview" data-online-player hidden><strong data-preview-title></strong><audio controls preload="none" aria-label="Contoh musik katalog"></audio></div>
      <div class="uw-music-list" data-online-results></div>
      <div class="uw-music-pagination"><button class="uw-button" type="button" data-catalog-page="previous" hidden>Sebelumnya</button><button class="uw-button" type="button" data-catalog-page="next" hidden>Berikutnya</button></div>
      <template data-online-track><article class="uw-music-track"><div><strong data-track-title></strong><small data-track-artist></small></div><button class="uw-button" type="button" data-track-preview>Dengarkan</button><form method="post">{!! app_csrf_field() !!}<input type="hidden" name="action" value="music_online"><input type="hidden" name="track_id"><button class="uw-button" type="submit" data-track-select>Pakai lagu ini</button></form><small data-track-restriction hidden>Hanya dapat didengarkan</small></article></template>
      @else
      <div class="uw-music-empty"><strong>Katalog online belum tersedia</strong><p>Kamu tetap bisa memilih musik tersimpan atau mengunggah lagu sendiri.</p></div>
      @endif
    </div>
    <div role="tabpanel" id="music-panel-upload-{{ $id }}" aria-labelledby="music-tab-upload-{{ $id }}" data-music-panel="upload" @if($initialMusicTab !== 'upload') hidden @endif>
      <form method="post" enctype="multipart/form-data" class="uw-form" data-music-upload>{!! app_csrf_field() !!}<input type="hidden" name="action" value="music"><input type="hidden" name="music_intent" value="upload">
        <label>File lagu<input type="file" name="music_file" accept="audio/mpeg,audio/mp4,audio/ogg,.mp3,.m4a,.ogg" required><small>MP3, M4A, atau OGG. Maksimal {{ format_bytes(media_upload_limit($owner)) }}. Lagu yang diunggah langsung dipasang dan dapat dipilih kembali.</small></label>
        <details><summary>Gunakan link audio</summary><label>Link file musik<input type="url" name="music_url" value="{{ $input['music_url'] ?? '' }}" maxlength="2000" placeholder="https://…/musik.mp3" data-music-url><small>Gunakan link langsung ke audio yang boleh kamu pakai. File yang diunggah akan didahulukan.</small></label></details>
        <button class="uw-button uw-primary" type="submit">Simpan lagu</button>
      </form>
    </div>
    <p class="uw-music-status" role="status" aria-live="polite" data-music-status></p>
  @else
    <p>Musik belum termasuk paket akunmu. <a href="{{ base_url('dashboard/billing.php') }}">Lihat paket</a></p>
  @endif
</section>
