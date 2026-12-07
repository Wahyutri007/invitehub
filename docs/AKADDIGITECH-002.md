# Akad Digitech: 12 tema nikah tambahan

Pilihan pemilik: **ambil 12 sisa tema Akad saja**, setelah 20 tema lain dikerjakan sesi001. Sumber: https://inv.akaddigitech.id/katalog-undangan/.

Batch002 terpasang pada proyek lokal `template-undangan`: Motion Castle Blue/Green, Motion China/Cocoa, Luxury Mamba04, Basic01–04, Nura02–04. Tidak beririsan dengan20 sumber batch001. Total Akad32 tema; katalog gabungan172 aktif dan192 baris tersimpan. Metadata: `resources/catalog/akaddigitech/batch-002.json`.

Preview mempertahankan markup, teks contoh, font, ornamen, foto, mockup asli dan musik dari sumber yang tersedia. Aset dimuat lokal. Setelah diterapkan, nama pasangan/orang tua/tamu, foto, acara, lokasi, galeri dan rekening mengikuti undangan pelanggan. Cerita contoh dibersihkan; cerita yang diisi pemilik memakai bagian konten editor. Kalender mengikuti judul, tanggal/jam dan lokasi acara pemilik.

## Keterbatasan sumber

Satu foto contoh LuxuryMamba04 (`IMG-20240627-WA0006-Renaldy-Kunil.webp`) mengembalikan404. Foto tersebut menggunakan salinan foto bawaan yang dapat diganti pelanggan; ornamen desain dipertahankan. Font AmiriBold sumber juga404, sehingga font stack sumber memakai fallback. Karena dua aset itu tidak tersedia, kesamaan100% pada aset tersebut tidak diklaim. Tidak menerobos WordPress REST/sitemap yang ditolak403.

## Bukti dan preservasi

`storage/app/akaddigitech-research/batch-002/` menyimpan inventaris, HTML sumber, hasil personalisasi, pemeriksaan browser dan receipt pemasangan. Cadangan sebelum penambahan: `storage/app/private/akaddigitech-002-20261203/baseline.json`.

- 24 pemeriksaan staging dan24 preview endpoint terpasang pada390/1440px: tombol buka, audio berjalan, jeda/putar saat kontrol tersedia, teks sumber, gambar lokal, tanpa overflow, request aset eksternal, respons gagal atau error JavaScript.
- 12 pemeriksaan personalisasi serta12 penerapan/edit/simpan dengan rollback; gaya blok tetap cocok.
- Audit akhir:180 baris katalog dan180 dokumen lama identik; fingerprint12 tabel undangan tetap. Tidak menonaktifkan/mengganti template sebelumnya.
- Seluruh78 tes aplikasi lulus (15.816 assertions); pemeriksaan format PHP lulus.
- Regresi browser membuktikan AOS, elemen tertunda dan elemen yang awalnya bergeser keluar layar tampil kembali; preferensi gerakan dikurangi dihormati.

Review akhir menemukan empat masalah penting sebelum pemasangan: nama/initial, batas kartu acara, cerita contoh dan kalender contoh. Semuanya ditangani dalam satu tahap perbaikan, dengan regresi `AkadRemainingTemplatesTest::test_owner_names_two_separate_events_and_story_replace_all_demo_details` yang memakai dua acara dengan tanggal, jam dan lokasi berbeda. Tidak ada temuan minor yang ditunda atau ruling yang belum disampaikan.

## Kendala penyimpanan lokal

Pemasangan sempat dibatalkan otomatis karenaC: penuh saat MySQL menulis berkas sementara. Paket unduhan sementara yang tidak aktif sejak28November dipindahkan secara reversibel ke `storage/app/private/temporary-download-archive-20261203/`, dengan lokasi asal dan SHA256 pada `moves.json`. Arsip lama dikompresi tanpa mengubah isi. Tidak menghapus aset template/data undangan atau mengubah konfigurasi/restart MySQL. Perubahan ini belum dideploy ke Rumahweb.
