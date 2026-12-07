# Akad Digitech: 20 tema nikah

Batch 001 menambahkan 20 tema nikah dari [katalog Akad Digitech](https://inv.akaddigitech.id/katalog-undangan/). Pemilik meminta menyelesaikan 20 ini dahulu. Total terverifikasi setelah pemasangan: **160 tema aktif**, naik dari 140 (120 pernikahan, 10 khitanan, 30 aqiqah).

Kartu baru memakai gambar mockup persegi asli, kartu putih membulat, judul biru, dan susunan 4/2/1 kolom pada desktop/tablet/ponsel. Katalog dapat dicari dengan **Akad Digitech**. Harga/paket serta tombol pemakaian mengikuti aplikasi.

| ID sumber | Tema | Referensi | ID aplikasi |
| --- | --- | --- | --- |
| 8916 | Menikah | [Sumber](https://inv.akaddigitech.id/menikah) | 5796 |
| 5379 | Premium 01 | [Sumber](https://inv.akaddigitech.id/premium) | 5797 |
| 5923 | Premium 03 | [Sumber](https://inv.akaddigitech.id/premium03) | 5798 |
| 6051 | Premium 04 | [Sumber](https://inv.akaddigitech.id/premium04) | 5799 |
| 10929 | Adat Banjar | [Sumber](https://inv.akaddigitech.id/adat-banjar/) | 5800 |
| 10930 | Adat Dayak | [Sumber](https://inv.akaddigitech.id/adat-dayak/) | 5801 |
| 10932 | Adat Melayu | [Sumber](https://inv.akaddigitech.id/adat-melayu/) | 5802 |
| 10700 | Adat Palembang | [Sumber](https://inv.akaddigitech.id/adat-palembang/) | 5803 |
| 21137 | Flower 1 | [Sumber](https://inv.akaddigitech.id/flower-1) | 5804 |
| 21138 | Flower 2 | [Sumber](https://inv.akaddigitech.id/flower-2) | 5805 |
| 21139 | Flower 3 | [Sumber](https://inv.akaddigitech.id/flower-3) | 5806 |
| 21140 | Flower 4 | [Sumber](https://inv.akaddigitech.id/flower-4) | 5807 |
| 2391 | Luxury Warm 01 | [Sumber](https://inv.akaddigitech.id/luxury-warm/) | 5808 |
| 2319 | Luxury Cool 02 | [Sumber](https://inv.akaddigitech.id/luxury-cool) | 5809 |
| 2212 | Luxury Monochrom 03 | [Sumber](https://inv.akaddigitech.id/luxury-monocrom) | 5810 |
| 15527 | Nura 01 | [Sumber](https://inv.akaddigitech.id/nura/) | 5811 |
| 4919 | Elegant 01 | [Sumber](https://inv.akaddigitech.id/elegant) | 5812 |
| 5045 | Elegant 02 | [Sumber](https://inv.akaddigitech.id/elegant02) | 5813 |
| 5180 | Elegant 03 | [Sumber](https://inv.akaddigitech.id/elegant03) | 5814 |
| 5245 | Elegant 04 | [Sumber](https://inv.akaddigitech.id/elegant04) | 5815 |

Dokumen sumber, CSS, font, foto, audio, dan pustaka galeri/Swiper/Lottie/particles.js tersedia lokal. Seluruh aset cocok dengan SHA-256 manifest; 20 mockup cocok byte demi byte dengan gambar asli. Delapan tema memakai library dan konfigurasi partikel asli. Sumber dengan ID sama dari provider berbeda tetap dibedakan melalui slug dan sourceProvider.

Nama, inisial, urutan pasangan, orang tua, tanggal, lokasi, tamu, foto, galeri, hadiah dan formulir menggunakan data pemilik. Foto contoh di stylesheet mendapat override per dokumen tanpa mengubah CSS bersama. Formulir preview tidak mengirim ke API; formulir undangan aktif menggunakan endpoint aplikasi. Kontrol musik varian responsif memakai satu pemutar, dan hitung mundur tetap berjalan setelah berganti tab.

Pemeriksaan:

- 40 pemeriksaan preview aplikasi: 20 tema pada 390/1440px; pembukaan, musik, teks sumber, gambar, aset lokal, JavaScript dan overflow.
- 20 penerapan tema, pengeditan dan penyimpanan diuji dalam transaksi; rollback terverifikasi.
- 20 pemeriksaan data pemilik serta 20 render browser untuk foto latar pemilik lulus.
- Kartu katalog diuji pada 390/768/1536px dengan mockup persegi dan 4/2/1 kolom.
- Seluruh 36 tes PHP terfokus lulus dengan 6.329 assertion; Pint lulus untuk kedua support class dan tes baru.
- Regresi browser membuktikan form preview diblokir, form aktif tetap bisa disubmit, timer berlanjut setelah tab berpindah, hadiah/galeri/partikel berfungsi, dan varian Elegant 01 menampilkan satu kontrol musik.
- Review terpisah tidak menyisakan temuan pada provider, foto CSS, form preview dan timer. Detektor UI hanya menandai elemen img dialog yang sumbernya baru diisi saat pengguna membuka foto; elemen itu berada dalam dialog tertutup.

Bukti mesin berada di `storage/app/akaddigitech-research/batch-001`: `installation.json`, `final-audit.json`, `installed-validation.json`, `owner-validation.json`, `catalog-owner-browser-validation.json`, dan `source-comparison/cover-metrics.json`. Manifest sumber: `docs/references/akaddigitech-2026-12-03.json`. Backup katalog privat tercatat di `installation.json`. Sebanyak 160 baris katalog sebelumnya dan 12 tabel data undangan diperiksa saat append.

Kemiripan memakai markup/CSS/font/aset sumber. Pengukuran cover dilakukan pada viewport yang sama, dengan layar pemuatan dan partikel acak dikecualikan dari pengukuran serta transisi dihentikan. Fase foto pada slideshow sumber dapat berbeda. Hasil rinci dicatat di `cover-metrics.json`. Keidentikan 100% untuk seluruh isi/interaksi belum dinyatakan: formulir, data pemilik, kontrol musik dan pemuatan mengikuti aplikasi.

Sebanyak 40 pasangan cover dibandingkan: 10 identik pada tingkat piksel. Rata-rata galat kanal warna 0,164%, maksimum 0,688%. Angka ini mengukur perbedaan bingkai yang ditangkap, bukan persentase kesamaan seluruh undangan.

Luxury Mamba 04 (ID 1710) diganti Nura 01 (ID 15527) karena foto wajib di sumber mengembalikan 404. Gambar Premium 17/Monochrom 01-03 pada contoh pemilik tidak muncul pada katalog yang dibaca; batch ini menggunakan 20 desain yang tersedia. Penawaran/harga mengikuti aplikasi.

Pembersihan dua berkas sementara pernah ditolak automatic approval review dengan alasan "blocked by policy"; berkas tersebut dibiarkan. Kompresi artefak riset dilakukan tanpa mengubah hash isi.
