@extends('layouts.marketing')

@section('top-ad')
<?php render_landing_ads('top_bar', 1); ?>
@endsection

@section('content')
@include('public.landing.hero')
<?php render_landing_ads('after_hero'); ?>

@include('public.home-catalog')

<section id="fitur" class="ih-making ih-section ih-container" aria-labelledby="ih-features-title">
  <div class="ih-feature-intro"><h2 id="ih-features-title">Isi undangan<br>bisa Anda ubah.</h2><p>Desain sudah tersedia. Foto, tulisan, musik, dan detail acara bisa Anda ubah sendiri melalui editor.</p>
    <div class="ih-feature-list">
      <article><h3>Sapaan untuk setiap tamu</h3><p>Kirim tautan undangan dengan nama tamu yang dituju.</p></article>
      <article><h3>Jadwal dan lokasi acara</h3><p>Satukan waktu, alamat, dan petunjuk lokasi di undangan.</p></article>
      <article><h3>RSVP dan ucapan</h3><p>Lihat konfirmasi kehadiran dan baca ucapan dari tamu Anda.</p></article>
    </div>
  </div>
  <div id="cara-kerja" class="ih-process" aria-labelledby="ih-process-title"><h2 id="ih-process-title">Cara membuat undangan</h2>
    <ol class="ih-process-steps">
      <li><span>01</span><div><h3>Pilih desain</h3><p>Buka preview untuk melihat isi dan tampilan undangannya.</p></div></li>
      <li><span>02</span><div><h3>Buat akun</h3><p>Daftar agar undangan bisa disimpan dan diedit kembali.</p></div></li>
      <li><span>03</span><div><h3>Lengkapi detail acara</h3><p>Masukkan nama, foto, tanggal, dan lokasi acara Anda.</p></div></li>
      <li><span>04</span><div><h3>Bagikan tautannya</h3><p>Kirim undangan yang sudah siap kepada tamu Anda.</p></div></li>
    </ol>
  </div>
</section>
<?php render_landing_ads('after_features'); ?>

<?php if (!empty($syari['enabled'])): ?>
<section id="syari" class="ih-syari ih-container ih-section" aria-labelledby="ih-syari-title">
  <div><p class="ih-eyebrow"><?= e($syari['landing_syari_eyebrow'] ?? 'Undangan Syar’i') ?></p><h2 id="ih-syari-title"><?= e($syari['landing_syari_title'] ?? 'Pilihan undangan Syar’i') ?></h2></div>
  <div class="ih-syari-copy"><p><?= e($syari['landing_syari_description'] ?? '') ?></p>
    <p class="ih-syari-note"><?= e($syari['landing_syari_note'] ?? '') ?></p><a class="ih-text-link" href="<?= e(base_url('auth/register.php')) ?>"><?= e($syari['landing_syari_cta'] ?? 'Buat undangan Anda') ?><x-marketing-icon name="arrow" /></a>
  </div>
</section>
<?php endif; ?>

<?php render_landing_ads('before_pricing'); ?>
@include('public.landing.pricing')

<section id="faq" class="ih-faq ih-section ih-container" aria-labelledby="ih-faq-title">
  <div><h2 id="ih-faq-title">Pertanyaan umum</h2><p>Tentang desain, isi undangan,<br>dan pilihan paket.</p></div>
  <div class="ih-faq-list">
    <details><summary>Perlukah keahlian desain untuk membuat undangan?<x-marketing-icon name="chevron" /></summary><p>Tidak. Pilih desain dari katalog, lalu ubah isi dan tampilannya melalui editor di dashboard. Nama, foto, jadwal, dan lokasi dapat Anda sesuaikan sendiri.</p></details>
    <details><summary>Apakah bisa menggunakan foto dan cerita sendiri?<x-marketing-icon name="chevron" /></summary><p>Bisa. Ganti foto contoh dengan foto Anda, tulis cerita, dan pilih komponen yang ingin ditampilkan pada undangan.</p></details>
    <details><summary>Apakah tersedia untuk acara selain pernikahan?<x-marketing-icon name="chevron" /></summary><p>Ya. Buka tab “Acara lain” pada katalog untuk melihat desain aqiqah, khitanan, dan pilihan acara yang tersedia.</p></details>
    <details><summary>Bagaimana memilih paket yang sesuai?<x-marketing-icon name="chevron" /></summary><p>Bandingkan jumlah undangan, kapasitas foto, penyimpanan, masa aktif, dan fitur pada bagian paket. Pilih sesuai kebutuhan acara Anda.</p></details>
    <details><summary>Bisakah undangan dibuat tanpa musik?<x-marketing-icon name="chevron" /></summary><p>Bisa. Musik dan komponen lain dapat dinonaktifkan. Anda bebas menentukan isi yang sesuai dengan acara dan nilai keluarga.</p></details>
  </div>
</section>

<section class="ih-closing" aria-labelledby="ih-closing-title"><div class="ih-container"><div><h2 id="ih-closing-title">Siapkan undangan Anda.</h2><p>Buat akun untuk menyimpan desain dan mulai mengisinya.</p></div><a class="ih-button ih-button-primary" href="<?= e(base_url('auth/register.php')) ?>">Buat undangan<x-marketing-icon name="arrow" /></a></div></section>
<?php render_landing_ads('floating', 1); ?>
@endsection
