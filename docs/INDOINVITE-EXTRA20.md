# Tambahan 20 tema pernikahan

Tanggal: 3 Desember 2026. Sesi: Codex-12. Status: selesai, terpasang dan terverifikasi.

Status katalog saat ini: **100 tema aktif**, terdiri dari 80 tema sebelumnya ditambah 20 tema nikah baru. Pemeriksaan database dan paginator aplikasi sama-sama menunjukkan 100.

Seluruh 20 tambahan terbaru sesi ini memakai tema nikah. Sumber: https://indoinvite.com/hasil/1952?contoh=1. Batch aktif tetap `resources/catalog/indoinvite/batch-extra-004.json`; manifest baru `docs/references/indoinvite-wedding-extra20-2026-12-03.json`.

20 pilihan sebelumnya dari sesi ini telah diaktifkan kembali melalui `resources/catalog/indoinvite/batch-extra-family-005.json`. Metadata identik dengan arsip sebelumnya; ID, dokumen dan berkas tetap sama. Batch nikah tetap tersedia secara bersamaan.

| ID | Tema |
| --- | --- |
| 478 | Adat-Carawang |
| 477 | Carawang-Heritage |
| 474 | New-Batik |
| 472 | Vintage-Butterfly |
| 471 | New-Butterfly |
| 467 | New-Prose |
| 463 | Adat-Mandailing |
| 447 | Luxury-Caramel |
| 446 | Super-Purple |
| 445 | My-Sakura |
| 439 | New-Purple |
| 437 | Super-Sunda |
| 432 | Customs Mongondow |
| 431 | New-Rose |
| 422 | Signature-Gold |
| 421 | Elegan-Picture |
| 420 | Every-Peacock |
| 419 | Aesthetic-Peacock |
| 415 | Eternal-Arabic |
| 408 | Eternal-Betawi |

Seluruh jenis adalah `wedding` dan seluruh URL sumber memakai `/s/1952/undangan/`. ID tidak beririsan dengan batch awal atau dua manifest sesi lain. Tema adat, batik, floral, foto dan elegan dipilih dari katalog pernikahan.

Verifikasi:

- 40 pemeriksaan staging pada lebar 390/1440 px: teks sumber, pembukaan, musik, gambar lokal, tanpa request eksternal atau error JavaScript.
- 40 pemeriksaan preview melalui endpoint aplikasi terpasang juga lulus pada lebar 390/1440 px.
- 20 pemeriksaan personalisasi: dua mempelai, kedua orang tua, acara, jam, lokasi, dan penggantian foto contoh.
- Seluruh 56 tes PHP lulus, 11.245 assertions, memakai SQLite terisolasi. Tes baru `ExtraWeddingTemplateCatalogTest` semula gagal pada batch khitanan, kemudian lulus setelah penggantian.
- 100 template tersimpan lulus uji apply, kesamaan style, edit/simpan dan rollback. Ini mencakup 80 aktif dan 20 pilihan lama yang dinonaktifkan.
- Semua rujukan aset lokal pada 20 dokumen tersedia; skrip, handler inline dan action formulir sumber dihapus.

Pada pergantian awal, 20 pilihan lama sempat dinonaktifkan sehingga jumlah aktif tetap 80. Koreksi jumlah kini mengaktifkannya kembali melalui transaksi, sehingga total aktif menjadi 100. Checksum baris katalog milik sesi lain sama. Fingerprint 12 tabel undangan juga sama, termasuk 13 undangan, 199 blok, 489 bagian, 8 media, 1 tamu dan 2 riwayat pembagian.

Cadangan sebelum pergantian: `D:/laragon/www/template-undangan/storage/app/private/template-catalog-backups/20261203-181525-wedding-extra20-543d7b87.json`.

Bukti dan runner: `storage/app/indoinvite-research/wedding-extra20/`. Log: `storage/logs/wedding-extra20-*.log`. Tidak memakai --replace dan tidak mengedit kelas aplikasi bersama.

Penyesuaian sumber 447 Luxury-Caramel: ketiga node `acara-luxcrml-p5` diberi `data-source-event-field="time"`, dan ketiga `acara-luxcrml-p6` diberi nilai `location`. Teks dan tampilan contoh tetap sama; jam/tempat contoh diganti saat personalisasi. Jika mengambil ulang sumber 447, pertahankan penandaan ini dan jalankan tes fakta acara.

Batas sumber: beberapa rujukan CSS/font sumber tidak tersedia atau ditolak daftar host sanitizer; rinciannya ada pada `stylesheet_failures` di dokumen. Semua gambar dan musik yang dipakai lokal telah diperiksa; tidak mengklaim identik piksel 100%.

Verifikasi akhir penambahan nikah: 20 tema nikah aktif, 40/40 preview aplikasi lulus, 20 thumbnail tersedia. Koreksi jumlah mempertahankan semua 20 pilihan sebelumnya dalam keadaan aktif. Pemeriksaan database terakhir sesudah uji rollback memastikan 12 tabel undangan dan baris katalog milik sesi lain tetap sama.

Koreksi jumlah: 16 tes terkait / 187 assertions lulus. Manifest aktif memuat tepat 100 ID unik, dan paginator katalog mengembalikan total 100. Fingerprint 12 tabel undangan serta 80 baris katalog lainnya tetap sama. Bukti: `storage/app/indoinvite-research/wedding-extra20/restored-to-100.json`. Cadangan koreksi jumlah: `D:/laragon/www/template-undangan/storage/app/private/template-catalog-backups/20261203-182708-restore-to-100-0a64c7dc.json`.

Koordinasi Codex-12: batch-wedding-extra-007 sudah menambahkan 20 tema nikah. ID sumber: 377, 373, 370, 368, 367, 344, 343, 256, 171, 238, 220, 219, 203, 202, 201, 199, 197, 196, 179, 178. ID 254 diganti 171 karena ornamen sumber 404. Tidak beririsan dengan batch 006; seluruh katalog lama dipertahankan. Rincian: INDOINVITE-WEDDING-EXTRA007.md.
