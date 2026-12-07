@php
  $poster = '/assets/images/adat/shared/couple-portrait-v2.png';
  $flowers = '/assets/images/adat/shared';
  $regionalArtwork = $region['artwork'];
@endphp
<main class="adat-invitation adat-style-{{ $region['identity']['style'] }}" data-invite-preview-root data-adat-province="{{ $region['scene']['id'] }}">
  <aside class="adat-desktop" aria-hidden="true">
    <img src="{{ $poster }}" alt="">
    <img class="adat-desktop-art adat-decoration" src="{{ $regionalArtwork }}" alt="">
    <div><p>Undangan Pernikahan</p><h2><span data-source-owner-field="bride_nickname">Alya</span> &amp; <span data-source-owner-field="groom_nickname">Raka</span></h2><p>{{ $region['province'] }}</p></div>
  </aside>
  <div class="adat-cover" data-source-cover>
    <div class="adat-cover-shell">
      <div class="adat-cover-title"><p>Undangan Pernikahan</p><h1><span data-source-owner-field="bride_nickname">Alya</span> <em>&amp;</em> <span data-source-owner-field="groom_nickname">Raka</span></h1><span class="adat-origin">{{ $region['tradition'] }} · {{ $region['province'] }}</span></div>
      <div class="adat-cover-stage">
        <img class="adat-cover-photo" src="{{ $poster }}" alt="Foto pasangan mempelai">
        <img class="adat-cover-art adat-decoration" src="{{ $regionalArtwork }}" alt="" aria-hidden="true" fetchpriority="high">
      </div>
      <div class="adat-cover-guest"><p id="kpd">Yth. Bapak/Ibu/Saudara/i</p><p>Dengan hormat, kami mengundang Anda untuk hadir di hari bahagia kami.</p><button type="button" data-open-invite>Buka Undangan</button></div>
    </div>
  </div>
  <div class="adat-content" data-source-content>
    <section class="adat-opening header-section" data-source-kind="intro" id="adat-opening">
      <div class="adat-section-title"><p>The Wedding of</p><h2><span data-source-owner-field="bride_nickname">Alya</span> &amp; <span data-source-owner-field="groom_nickname">Raka</span></h2><p data-source-event-date="numeric">20.06.2027</p></div>
      <div class="adat-floral-frame">
        <img class="adat-frame-photo" src="{{ $poster }}" alt="Foto contoh pasangan mempelai" fetchpriority="high">
        <span class="adat-oval-line" aria-hidden="true"></span>
        <img class="adat-ornamental-frame adat-decoration" src="{{ $regionalArtwork }}" alt="" aria-hidden="true" decoding="async">
      </div>
      <p class="adat-tradition">{{ implode(' · ', $region['identity']['ornaments']) }}</p>
      <div class="adat-greeting ucapan_pembuka_cli"><p>Dengan penuh kasih dan rasa syukur, kami mengundang Bapak/Ibu/Saudara/i untuk merayakan pernikahan kami.</p></div>
    </section>
    <section class="adat-section adat-couple" data-source-kind="couple" id="adat-couple">
      <img class="adat-section-art adat-decoration" src="{{ $regionalArtwork }}" alt="" aria-hidden="true" loading="lazy">
      <h2>Mempelai</h2>
      <div class="adat-person"><div class="adat-portrait"><div class="foto_wanita_cli"><img src="{{ $flowers }}/bride-portrait-v2.png" alt="Mempelai perempuan" loading="lazy"></div><img class="adat-person-ornament adat-decoration" src="{{ $regionalArtwork }}" alt="" aria-hidden="true" loading="lazy"></div><div class="data_wanita_cli"><h3 data-source-owner-field="bride_name">Alya Contoh</h3><p class="detail-pengantin">Putri dari Bapak dan Ibu</p></div></div>
      <span class="adat-ampersand" aria-hidden="true">&amp;</span>
      <div class="adat-person"><div class="adat-portrait"><div class="foto_pria_cli"><img src="{{ $flowers }}/groom-portrait-v2.png" alt="Mempelai laki-laki" loading="lazy"></div><img class="adat-person-ornament adat-decoration" src="{{ $regionalArtwork }}" alt="" aria-hidden="true" loading="lazy"></div><div class="data_pria_cli"><h3 data-source-owner-field="groom_name">Raka Contoh</h3><p class="detail-pengantin">Putra dari Bapak dan Ibu</p></div></div>
    </section>
    <section class="adat-section adat-date" data-source-kind="countdown"><h2>Save the Date</h2><div class="simply-countdown"></div></section>
    <section class="adat-section adat-events" data-source-kind="events" id="adat-events">
      <h2>Hari Bahagia Kami</h2>
      @foreach(['Akad / Pemberkatan', 'Resepsi Pernikahan'] as $title)
      <article class="data_acara_cli"><h3 data-source-event-field="title">{{ $title }}</h3><p data-source-event-date="full">Minggu, 20 Juni 2027</p><p data-source-event-field="time">09:00 WIB — Selesai</p><p data-source-event-field="location">Tempat acara · {{ $region['province'] }}</p><a class="adat-button" href="https://maps.google.com/" target="_blank" rel="noopener noreferrer">Lihat Lokasi</a></article>
      @endforeach
    </section>
    <section class="adat-section" data-source-kind="gallery" id="adat-gallery"><h2>Gallery of Love</h2><div class="galery_cli adat-gallery-grid">@foreach(range(0,3) as $photo)<img src="{{ $poster }}" alt="Foto contoh pasangan mempelai" loading="lazy">@endforeach</div></section>
    <section class="adat-section" data-source-kind="gifts"><h2>Wedding Gift</h2><p>Doa restu Anda merupakan karunia yang sangat berarti bagi kami.</p><div class="titip_hadiah_cli"><p>Informasi hadiah akan ditampilkan setelah diisi oleh pemilik undangan.</p></div></section>
    <section class="adat-section" data-source-kind="rsvp" id="adat-rsvp"><h2>RSVP &amp; Ucapan</h2><div class="kehadiran_cli"><form data-preview-form><label>Nama<input name="guest_name" required placeholder="Nama Anda"></label><label>Kehadiran<select name="attendance"><option value="hadir">Hadir</option><option value="tidak_hadir">Tidak hadir</option></select></label><label>Jumlah tamu<input type="number" name="pax" min="1" max="10" value="1"></label><label>Ucapan dan doa<textarea name="message" required rows="3"></textarea></label><button type="submit">Kirim Ucapan</button></form></div></section>
    <section class="adat-section adat-ending thank-section" data-source-kind="footer"><h2>Terima Kasih</h2><p>Kehadiran dan doa restu Anda melengkapi kebahagiaan kami.</p><h3 class="adat-ending-names"><span data-source-owner-field="bride_nickname">Alya</span> &amp; <span data-source-owner-field="groom_nickname">Raka</span></h3><img class="adat-ending-art adat-decoration" src="{{ $regionalArtwork }}" alt="" aria-hidden="true" loading="lazy"></section>
  </div>
  <nav class="adat-navigation" aria-label="Bagian undangan"><a href="#adat-opening">Awal</a><a href="#adat-couple">Mempelai</a><a href="#adat-events">Acara</a><a href="#adat-gallery">Galeri</a><a href="#adat-rsvp">RSVP</a></nav>
  <audio id="playAudio" preload="none" loop src="/assets/templates/indoinvite/8313b068def2a5d0127a5d5e.mp3"></audio>
</main>
