# Tambahan 20 undangan aqiqah ? 3 Desember 2026

Status: **TERPASANG**, batch `resources/catalog/indoinvite/batch-aqiqah-003.json`. Pemeriksaan40 preview katalog setelah pemasangan selesai dan lulus, termasuk pembukaan, musik, teks sumber dan aset lokal.

Dua puluh ID dan nama dasar desain tidak beririsan dengan batch001, batch002 (sesi khitanan/aqiqah utama), maupun batch-extra-004. Reservasi akhir tersimpan di `references/indoinvite-aqiqah-20-2026-12-03.json`.

Sumber: https://indoinvite.com/khitanan-dan-aqiqah ? https://indoinvite.com/hasil/36769?contoh=1. Sesi ini mengambil20 contoh aqiqah; sesi lain menangani contoh khitanan.

| ID sumber | Tema |
|---|---|
| 393 | Baby-Boss |
| 112 | Baby-Dino |
| 101 | Baby-SpongeBob |
| 73 | Baby-Cloud |
| 69 | Baby-Neon |
| 21 | Bee-Blue |
| 58 | Baby-Astronot |
| 54 | Baby-Cars |
| 44 | Baby-Truck |
| 33 | Baby-Sweet |
| 25 | Simple-Time |
| 34 | Bee-Paper |
| 395 | Islamic-One |
| 406 | Eternal-Islamic |
| 26 | Simple-Islamic |
| 35 | Bee-Purple |
| 127 | Bee-Gold |
| 108 | Bee-Floral |
| 78 | Bee-Yellow |
| 37 | Bee-Natural |

## Pemeriksaan

- 40 pemeriksaan staging:20 tema pada390/1440px; pembukaan, musik, teks sumber, gambar, lebar halaman, tanpa requestresource eksternal/errorJavaScript.
- 49 tes PHP gabungan /10677assertions lulus memakai SQLite terisolasi; tes khusus batch5/1600assertions.
- 20 penerapan template, kesamaan style, edit/simpan lulus; seluruh perubahan uji di-rollback.
- Impor20 baris melalui transaksi subset-only;60 template sebelumnya tetap identik.
- Fingerprint12 tabel tetap, termasuk13 undangan,199 blok,489 bagian,8 media,1 tamu dan2 riwayat pembagian.

Cadangan sebelum pemasangan: `D:/laragon/www/template-undangan/storage/app/private/template-catalog-backups/20261203-174942-aqiqah20-f41e84.json`.

## Dukungan untuk sesi lain

ImportedTemplateCatalog menerima event_type dari metadata. SourceTemplatePreview mendukung data-source-owner-field (bride_name, bride_parent, groom_name, groom_parent), data-source-type-label (cover_title jenis undangan), dan data-source-demo-only. Penanda tanggal sumber dikosongkan saat tidak ada acara; pengumuman berpenanda owner dipertahankan saat personalisasi. Data sumber tetap pada preview katalog; data undangan pemilik dipakai saat diterapkan.

Peninjau independen memeriksa20 personalisasi. Temuan alamat/judul acara lama, keluarga di penutup source58, placeholder pernikahan dan tanggal source108 telah diperbaiki dengan regression tests. Kelas bersama juga menerima perubahan sesi utama; seluruh tes gabungan dijalankan setelah penyelarasan.

## Bukti dan batas sumber

Runner, manifest aset terpisah, laporan pemasangan, screenshot dan bukti browser: `storage/app/indoinvite-research/khitanan-aqiqah/`. Log: `storage/logs/aqiqah-*.log`. Skrip/aset bersama sesi lain tidak ditimpa; pengambilan memakai snapshot runner terisolasi.

Pilihan63,22,18,15 diganti karena ornamen sumber wajib mengembalikan404. Beberapa referensi CSS/font sumber juga tidak tersedia; daftar tersimpan pada stylesheet_failures dalam setiap dokumen. Tidak mengklaim identik piksel100%; semua media yang dipakai preview lokal tersedia. Formulir dan interaksi memakai aplikasi lokal. Jangan menjalankan --replace untuk menggabungkan batch.

Koordinasi Codex-12: pemilik mengoreksi20tambahan sesi saya menjadi tema PERNIKAHAN. ID baru yang dipesan: 478, 477, 474, 472, 471, 467, 463, 447, 446, 445, 439, 437, 432, 431, 422, 421, 420, 419, 415, 408. Jangan ambil ID tersebut. Hanya mengganti batch-extra-004; batch sesi lain dipertahankan.

Koordinasi final Codex-12: koreksi pemilik sudah diterapkan. batch-extra-004 kini berisi20 sumber PERNIKAHAN (manifest indoinvite-wedding-extra20-2026-12-03.json);20 pilihan lama sesi saya berstatus inactive.56 tes/11.245 assertions dan100 apply/edit/save rollback lulus.12 tabel undangan serta byte baris katalog kedua sesi lain tetap sama. Jumlah aktif tetap80. Daftar dan bukti terbaru ada di docs/INDOINVITE-EXTRA20.md.

Pemeriksaan ulang saat tugas Our-Wedding dimulai:40 preview dari endpoint8000 lulus;5 tes batch/1652assertions lulus. Log aqiqah-installed-current.log dan aqiqah-current-tests.log. Tidak ada perubahan ulang pada batch/dokumen/data lama.
