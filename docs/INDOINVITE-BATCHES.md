# Katalog IndoInvite lokal

## Status 3 Desember 2026

IndoInvite kini berisi **140 template aktif**, dengan160 baris tersimpan, setelah tambahan006 dan007. Akad Digitech menambah32 tema nikah (20 pada001 dan12 sisa pada002), sehingga katalog gabungan **172 aktif/192 tersimpan**.20 pertama pada batch001 tetap: `161, 79, 191, 114, 134, 198, 166, 91, 32, 113, 523, 522, 521, 520, 519, 518, 517, 516, 515, 514`. Sesuai koreksi pemilik, batch002 IndoInvite berisi20 tema pernikahan berbeda;20 pilihan khitanan/aqiqah002 lama tetap tersimpan inactive. Seluruh batch/data undangan sebelumnya dipertahankan. Bukti terbaru: [006](INDOINVITE-WEDDING-006.md), [Akad002](AKADDIGITECH-002.md).

Catatan batch lanjutan: [002 terbaru](INDOINVITE-WEDDING-002.md), [riwayat002](INDOINVITE-FAMILY-002.md), [003](INDOINVITE-AQIQAH-20.md), [004](INDOINVITE-EXTRA20.md). Jangan mengganti katalog gabungan hanya dengan satu batch.

Instruksi terbaru pemilik menggantikan pendekatan 13 blok generik dan simulator HP. Preview kini membuka halaman penuh di tab baru dari beranda, katalog dashboard, katalog admin dan daftar undangan. Setiap preview mempertahankan markup, teks/foto contoh, CSS/font/aset lokal, urutan halaman, dan musik sumber. Tema 520/521 memakai navigasi slide dan dialog isi yang ditangani skrip lokal.

Dokumen sumber tersimpan di `resources/catalog/indoinvite/previews/`; aset berada di `public/assets/templates/indoinvite/`. Tidak ada skrip atau pengiriman formulir ke layanan sumber. Formulir dalam contoh tidak mengirim data. Setelah template diterapkan, nama, orang tua, foto, seluruh tanggal/jam/tempat, galeri dan rekening berasal dari undangan pemilik; RSVP dan ucapan memakai endpoint aplikasi ini.

## Kelanjutan sesi yang terhenti

Sesi `01a23713-177c-75a2-8353-f4b9bec6d0c5` berhenti pada peninjauan akhir. Pergantian katalog dan cadangan sebelumnya sudah selesai; kelanjutan ini tidak mengulang penghapusan atau impor katalog.

Perbaikan akhir mencakup penggantian fakta acara pada seluruh variasi layout, penanganan format blok database, bagian tersembunyi/dihapus, urutan bagian, gaya tipografi dan latar, serta cerita yang diedit. Data rekening tidak dipublikasikan ketika blok hadiah tidak tersedia. Cerita contoh tidak ikut menjadi cerita pemilik.

Interaksi lokal mencakup pembukaan, musik/jeda dan penanganan kegagalan audio, penghentian audio saat halaman ditinggalkan, hitung mundur/kalender, animasi saat digulir, pembesaran galeri, serta pop-up isi dan navigasi tema slide. Thumbnail katalog dihasilkan ulang dari screenshot preview yang sudah diperiksa.

## Data yang dipertahankan

Cadangan pergantian terakhir: `storage/app/private/template-catalog-backups/20261203-122313-cfab4102.json`.

Checksum terhadap cadangan tersebut tetap cocok untuk **13 undangan, 199 blok, 489 bagian, 1 tamu, 8 media, 2 riwayat pembagian**, dan tabel respons/acara/galeri/hadiah yang diperiksa. Pengujian penerapan/edit 20 template menggunakan transaksi yang dibatalkan. Tidak ada perubahan tersimpan pada data undangan pengguna.

## Verifikasi

Koreksi002 menjadi pernikahan:58 tes PHP /12.180 assertions;40 cek staging dan40 cek preview endpoint terpasang pada390/1440px;20 personalisasi mempelai/orang tua/acara/lokasi;120 apply/edit/save/style parity dengan rollback; teks100 komposisi katalog aktif cocok sumber. Audit mempertahankan80 baris katalog lain,100 hash dokumen lama, serta12 tabel undangan. Peninjauan akhir tidak menemukan masalah material. Catatan002 terbaru mencatat bukti dan cadangannya.

Riwayat penambahan002 sebelum koreksi pemilik:

Tambahan002:56 tes PHP /11.245assertions;40 cek staging;44 cek halaman terpasang (20 tema002 plus520/521 pada390/1440);80 penerapan/edit/simpan dengan rollback; pemeriksaan navigasi390/1440 dan lima interaksi sumber lulus. `scripts/verify-catalog-source-text.php` membuktikan teks80 komposisi yang benar-benar tersimpan cocok,20 baris/dokumen awal dan fingerprint12 tabel undangan tetap. Metadata source_region_version2 hanya untuk002; dokumen tanpa penanda mempertahankan pemetaan blok lama. Peninjau akhir mengonfirmasi temuan material selesai. Detail bukti di catatan002.

Riwayat penyelesaian20 tema awal:

- 40 tes PHP / 7.144 assertions, memakai SQLite terisolasi.
- 40 pemeriksaan preview pada lebar 390/1440px: teks sumber, pembukaan, musik, gambar, lebar halaman, tanpa request resource eksternal atau error JavaScript.
- Tes interaksi tambahan: hitung mundur/kalender, gerakan normal, galeri, musik dan siklus halaman, pop-up kedua tema slide.
- Uji beranda membuka preview halaman penuh, pembukaan dengan keyboard, jeda musik, dan kegagalan audio.
- 20 penerapan template/edit/simpan lulus; rollback dan checksum terverifikasi.
- Pemeriksaan PHP/JavaScript, Pint pada kelas/tes yang diubah, dan kompilasi Blade lulus.
- Temuan material peninjau independen sudah diperbaiki dan diperiksa ulang.

Bukti browser berada di `storage/app/indoinvite-research/source-validation/`; log terakhir berada di `storage/logs/template-*.log`. Catatan pelaksanaan: `superpowers/plans/2026-12-03-template-source-preview-finish.md`.

## Menjalankan pemeriksaan

Server yang dipakai untuk verifikasi: `http://127.0.0.1:8017`, dengan document root proyek ini. Jalankan tes database dalam terminal/proses terpisah dari perintah impor.

```powershell
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = ':memory:'
php artisan test
```

```powershell
$env:INVITATION_BASE_URL = 'http://127.0.0.1:8017'
node tests/source-template-previews.cjs
# Pemeriksaan terarah jika hanya satu batch berubah:
node tests/source-template-previews.cjs --ids=513,512,511,510,509,508,507,506,505,504,503,502,501,500,498,497,496,495,494,493,520,521
node --test tests/source-template-interactions.cjs
node tests/catalog-preview-navigation.cjs
python scripts/generate-imported-thumbnails.py --source
php tests/imported-template-application.php
php scripts/verify-catalog-source-text.php
```

`tests/catalog-preview-navigation.cjs` menggantikan uji simulator lama karena alurnya sudah diganti pemilik. Jangan menjalankan `templates:import --replace` hanya untuk melanjutkan pemeriksaan.

## Batas kecocokan

Tidak diklaim identik piksel 100%. Sejumlah aset pada sumber sendiri mengembalikan 404; daftar aktual tersimpan di `storage/app/indoinvite-research/source-html/stylesheet-failures.json`. Logo bank yang tidak tersedia menggunakan penanda lokal. Layanan toko/pengiriman hadiah eksternal tidak dijalankan dari contoh lokal. Antarmuka contoh dipertahankan sejauh konten/aset sumber tersedia, sedangkan data undangan dan pengiriman formulir mengikuti aplikasi lokal.
