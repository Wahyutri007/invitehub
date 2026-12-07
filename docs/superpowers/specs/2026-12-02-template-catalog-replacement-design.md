# Penggantian katalog template dengan acuan IndoInvite

Status historis: rancangan awal di bawah ditulis sebelum pelaksanaan. Pengguna kemudian memilih rekonstruksi langsung melalui browser per 20 template dan mengizinkan penggantian katalog saja. Batch pertama sudah dipasang; keputusan dan status terkini ada di `../plans/2026-12-02-browser-template-batches.md` dan `../../INDOINVITE-BATCHES.md`. Pernyataan keputusan yang masih tertunda di bawah tidak lagi berlaku.

## Permintaan dan batas data

Pengguna meminta seluruh template lama diganti dengan template dan komponen dari https://indoinvite.com/. Pengguna sudah menegaskan bahwa hanya katalog template yang diganti; seluruh undangan/acara pengguna harus dipertahankan.

Sistem tetap memakai Laravel 12, Blade, dan editor blok yang sudah tersedia. Penggantian tidak mencakup akun, transaksi, langganan, tamu, RSVP, ucapan, media unggahan pengguna, atau isi dan desain undangan yang sudah disimpan. Alasan bisnis di luar permintaan penggantian belum diberikan dan tidak diasumsikan.

## Temuan terverifikasi

- Database lokal: 462 template, terdiri dari 454 aktif dan 8 nonaktif; 12 undangan; 186 blok undangan; 1 entri tamu; 4 entri media template. Angka berasal dari query baca pada 2 Desember 2026.
- `InvitationTemplateCatalog` menghasilkan 450 template dalam 9 jenis acara. Seeder memperbarui katalog tersebut dan lima slug template awal.
- `ensure_template_library_schema()` juga mengisi lima template awal ketika tabel kosong. Menghapus baris saja tidak cukup untuk mengganti sumber katalog secara permanen.
- Template disimpan sebagai `wedding_templates.blocks_json`; penerapan template menyalin blok ke undangan melalui `apply_wedding_template()`. Referensi `selected_template_id`, tema, dan URL aset tetap harus diaudit sebelum template lama dibuang.
- Editor saat ini memiliki 41 jenis blok, termasuk 8 blok kustom. Keberadaan definisi belum membuktikan seluruh perilaku sudah setara dengan IndoInvite.
- Katalog preview pernikahan publik IndoInvite berisi 477 ID tema berbeda pada saat pengambilan. Manifest metadata tersimpan di `docs/references/indoinvite-catalog-2026-12-02.json`. Semua ID preview yang ditemukan dalam HTML katalog berhasil dipetakan tanpa konflik nama.
- Seluruh 13 tautan katalog langsung pada homepage sudah dicoba. Katalog pernikahan dan 8 katalog lainnya memberikan kumpulan 477 ID yang sama. Tiga halaman tidak menghasilkan ID preview yang dapat diekstrak dan satu permintaan gagal; empat katalog ini belum dapat dinyatakan lengkap. Rincian ada di `docs/references/indoinvite-catalog-coverage-2026-12-02.json`. Angka 477 bukan klaim jumlah seluruh tema IndoInvite.
- Dua preview diperiksa: Super-Classic (161) dan Royale-Primary (518). HTML memuat stylesheet, font, aset visual, animasi, dan formulir yang bergantung pada server eksternal. Formulir RSVP/ucapan dan hadiah tidak dapat disalin dengan action aslinya ke aplikasi kita.
- Situs publik tidak memberikan source server atau paket template editor dalam halaman yang diperiksa. Tidak ada akses administrator, export, atau API privat yang tersedia dalam sesi ini.
- Workspace sudah mempunyai banyak perubahan pengguna sebelum pekerjaan ini. Perubahan tersebut harus dipertahankan; jangan reset atau mengembalikan seluruh berkas ke Git HEAD.

## Pendekatan

1. **Migrasi dari source/export yang tersedia.** Jika pengguna mempunyai paket sumber template beserta aset dan komponen, audit paket lalu konversi ke format blok lokal. Ini jalur untuk mempertahankan detail asli selengkap mungkin; format dan kelengkapannya perlu diperiksa sebelum menjanjikan kecocokan penuh.
2. **Bangun ulang untuk editor lokal dari referensi publik.** Gunakan daftar tema publik sebagai daftar kerja, periksa setiap desain, dan implementasikan ulang tampilan serta perilaku dengan komponen lokal. Keterbatasan reproduksi harus ditandai per tema. Ini rekomendasi jika paket sumber tidak tersedia, tetapi merupakan rekonstruksi, bukan salinan identik seluruh sistem IndoInvite.

Pilihan pendekatan belum diputuskan pengguna. Menyalin HTML halaman beserta skrip dan endpoint eksternal tidak memenuhi hasil yang diminta: data demo, pengiriman formulir, editor, dan layanan hadiah tetap terikat pada sistem lain.

## Hasil yang harus tersedia sebelum pergantian

- Manifest final seluruh katalog acara yang termasuk permintaan, dideduplikasi berdasarkan identitas sumber, dengan status setiap tema: terinventarisasi, dipetakan, siap diuji, atau lolos pemeriksaan.
- Setiap tema menjadi template nyata yang dapat dipilih, dipratinjau, diedit, dan diterapkan; bukan hanya thumbnail, iframe situs asal, atau nama baru untuk desain generik yang sama.
- Perbedaan antar tema mencakup komposisi, warna, tipografi, dekorasi, latar, dan animasi sesuai sumber yang berhasil diverifikasi.
- Aset yang diperlukan disimpan bersama aplikasi; manifest mencatat asal dan keterkaitan dengan template. Konten pribadi pada demo tidak digunakan sebagai data pengguna lokal.
- Setiap formulir dan aksi memakai endpoint lokal yang sesuai. Tidak ada RSVP, ucapan, hadiah, atau data tamu yang dikirim ke IndoInvite akibat penggunaan template.
- Tidak ada janji fitur layanan eksternal seperti toko/pengiriman hadiah hanya karena tombolnya terlihat di demo. Kebutuhan layanan tersebut harus dipisahkan dari komponen tampilan template dan ditentukan jika pengguna memang memintanya.

## Pemetaan komponen awal

| Bagian referensi | Komponen lokal | Pekerjaan sebelum dianggap setara |
| --- | --- | --- |
| Sampul dan tombol buka | `cover` | Tata letak, transisi, nama tamu, perilaku audio |
| Profil penyelenggara/pasangan | `couple`, `intro` | Binding data menurut jenis acara |
| Jadwal dan hitung mundur | `events`, `schedule`, `countdown` | Tanggal, zona waktu, beberapa sesi acara |
| Cerita, doa, kutipan | `story`, `prayer`, `quote` | Konten dinamis dan susunan blok |
| Foto, video, streaming | `gallery`, blok foto, `event-video`, `livestream` | Media lokal, tampilan seluler, modal |
| Lokasi dan kalender | `map`, `save-date` | URL lokasi dan data acara pengguna |
| RSVP dan ucapan | `rsvp`, `comments` | Endpoint lokal, validasi, persistensi, akses |
| Amplop digital | `gifts` | Rekening milik acara; bukan checkout toko eksternal |
| QR tamu | `guest-qr` | Alur tamu dan pemeriksaan akses lokal |
| Musik dan animasi | Pengaturan dan renderer yang ada | Audio setelah interaksi, gerakan, reduced motion |

Pemetaan ini merupakan titik awal dari definisi lokal dan preview sampel, bukan audit kesetaraan seluruh tema.

## Urutan migrasi dan pemulihan

1. Selesaikan sumber pengganti dan daftar tema. Katalog lama tetap melayani pengguna selama persiapan.
2. Buat cadangan tabel template dan metadata medianya, serta daftar aset yang masih dirujuk undangan. Buktikan cadangan dapat dibaca kembali sebelum perubahan database.
3. Siapkan katalog baru di staging terpisah dari template aktif. Validasi seluruh blok, media, identitas tema, dan tidak adanya URL aksi ke server sumber.
4. Uji preview, pengeditan, pembuatan undangan baru, dan penerapan template. Ambil contoh setiap keluarga layout untuk pemeriksaan visual manual; validasi struktural dan aset berlaku untuk seluruh tema.
5. Ganti sumber seeder/default katalog agar instalasi dan seeding selanjutnya tidak menghidupkan ulang koleksi lama.
6. Setelah pengganti lolos, lakukan pergantian katalog dengan transaksi. Putuskan penanganan ID lama berdasarkan audit pemakaian: jangan merusak `selected_template_id` atau mengubah desain undangan yang sudah tersimpan. Jika referensi harus dipertahankan, pisahkan arsip template lama dari katalog yang dapat dipilih.
7. Jangan menghapus berkas latar/dekorasi/foto lama yang masih dipakai blok undangan. Pembersihan aset hanya boleh menyentuh aset yang terbukti tidak lagi dirujuk dan sudah dicadangkan.
8. Verifikasi jumlah dan isi undangan, blok, tamu, serta data terkait tetap sama. Pemulihan harus mengembalikan katalog dan referensinya jika pergantian gagal.

## Pembuktian selesai

- Semua tema dalam manifest final memiliki implementasi dan hasil pemeriksaan; laporkan jumlah sukses dan pengecualian secara nyata.
- Template lama tidak muncul sebagai pilihan di katalog publik, dashboard, maupun daftar pemilihan template. Arsip dan cadangan bukan pilihan aktif.
- Tidak ada undangan atau data pengguna yang terhapus; desain dan aset undangan yang ada tetap tampil.
- Pratinjau dan hasil undangan cocok, pengeditan tersimpan, dan formulir berjalan pada sistem lokal.
- Seeder/default tidak membuat ulang koleksi lama.
- Pengujian menggunakan database terisolasi, karena `phpunit.xml` saat ini belum menunjuk database testing terpisah secara eksplisit.

## Keputusan yang masih dibutuhkan

Apakah pengguna mempunyai source/export template IndoInvite untuk dimigrasikan, atau memilih rekonstruksi template dan komponen dari preview publik? Link publik saja belum menentukan sumber yang cukup untuk salinan identik semua template dan perilaku.

## Referensi

- Situs: https://indoinvite.com/
- Katalog yang diinventarisasi: https://indoinvite.com/hasil/1952?contoh=1
- Sampel klasik: https://indoinvite.com/s/1952/undangan/161?contoh=1
- Sampel dekoratif: https://indoinvite.com/s/1952/undangan/518?contoh=1

Rancangan sudah diperiksa oleh agen peninjau; tidak ditemukan pertanyaan material tambahan di luar pilihan source/export versus rekonstruksi yang disebutkan di atas. Manifest sudah divalidasi: 477 identitas unik, semuanya mempunyai nama, URL thumbnail, dan URL preview.

Pada tahap ini perubahan hanya berupa dokumen rancangan dan inventaris metadata. Belum ada source aplikasi, template aktif, atau data pengguna yang diubah.
