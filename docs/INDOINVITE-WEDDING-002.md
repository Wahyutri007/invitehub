# Batch002:20 tema pernikahan pengganti

Koreksi pemilik “ambil yg nikahan aja dulu yg beda” mengganti pilihan002 sebelumnya. Seluruh20 tema pengganti berjenis `wedding`, memakai sumber akun1952, dan ID/nama tidak beririsan dengan batch lain. Batch002 lama dinonaktifkan; dokumen/asetnya disimpan agar referensi tersimpan tetap tersedia. Tidak mengubah batch001/003/004/005.

| ID | Tema |
| --- | --- |
| 492 | Slide-Carousel-FloKalbar |
| 490 | Nea-Pure |
| 489 | Maso-Rustic |
| 488 | Islamic-Eternal |
| 487 | Islamic-Serenity |
| 486 | Islamic-Pure |
| 485 | Slide-Carousel-Symphony |
| 484 | Slide-Carousel-Housbrown |
| 482 | Chinese-Red |
| 479 | Slide-Carousel-Sage |
| 480 | Slide-Carousel-Safari |
| 475 | Slide-Carousel-Javaus |
| 469 | Slide-Carousel-Sakura |
| 443 | Slide-Carousel-Batik |
| 441 | Slide-Carousel-DayakTribe |
| 438 | New-Formal |
| 430 | Formal-Yellow |
| 423 | Formal-Purple |
| 407 | Eternal-Flowers |
| 399 | Aesthetic-Symphony |

Metadata: `resources/catalog/indoinvite/batch-002.json`. Manifest: `references/indoinvite-wedding-batch002-2026-12-03.json`. Pengambilan memakai snapshot runner terisolasi pada `storage/app/indoinvite-research/wedding-batch002/`, tanpa mengubah sanitizer/renderer aplikasi bersama.483 Mariner diganti479 Sage karena ornamen wajib sumber mengembalikan404.

Nama kedua mempelai, kedua orang tua, foto, acara dan lokasi telah diperiksa dengan data pemilik. Thumbnail WebP dibuat dari screenshot390px yang lulus pemeriksaan. Contact sheet dan screenshot390/1440 berada pada direktori bukti tersebut.

Pemasangan:

- `scripts/replace-family-batch-with-weddings.php --snapshot` mencadangkan100 baris katalog,100 hash dokumen lama dan12 tabel undangan.
- `--install` menambahkan20 tema nikah dan menonaktifkan tepat20 pilihan lama002. Jumlah aktif tetap100;120 baris disimpan.80 baris katalog lain tidak berubah.
- Cadangan dan receipt: `storage/app/private/wedding-batch002-20261203/`. Snapshot metadata002 lama disimpan terpisah dari batch aktif.
- Audit setelah pengujian memastikan20 pengganti aktif,20 lama inactive,80 baris katalog lain identik,100 hash dokumen lama identik, dan12 tabel undangan tidak berubah.

Verifikasi selesai:58 tes PHP /12.180 assertions;40 pemeriksaan staging dan40 pemeriksaan endpoint preview terpasang pada390/1440px;20 personalisasi;120 penerapan/style parity/edit/simpan dengan rollback; teks100 komposisi katalog aktif cocok sumber; peninjau read-only tidak menemukan masalah material. Pint dan pemeriksaan PHP lulus. Log `storage/logs/wedding-batch002-*.log` mencatat hasil.

Pekerjaan pada proyek lokal. Batas kesesuaian sumber sama dengan katalog sebelumnya: referensi CSS/font yang tidak tersedia tercatat pada stylesheet_failures; seluruh gambar/musik yang dipakai telah diperiksa. Tidak mengklaim kesamaan piksel100% tanpa batas.
