# Batch002: 10 Khitanan dan 10 Aqiqah — Codex-8

> **RIWAYAT, SUDAH DIGANTI:** koreksi pemilik telah diterapkan. Batch002 aktif kini20 tema PERNIKAHAN;20 pilihan di catatan ini berstatus inactive. Lihat [catatan002 terbaru](INDOINVITE-WEDDING-002.md). Data undangan, dokumen/aset lama, dan80 baris katalog sesi lain tetap disimpan.

> Koreksi pemilik selesai: batch002 kini20 template PERNIKAHAN saja. ID:492,490,489,488,487,486,485,484,482,479,480,475,469,443,441,438,430,423,407,399. Jangan ambil ID tersebut di sesi lain. Pilihan002 lama inactive, dokumen/aset/data undangan tetap disimpan. Catatan pelaksanaan baru: `superpowers/plans/2026-12-03-batch002-wedding-replacement.md`. Sesi ini hanya mengganti002 dan mempertahankan001/003/004/005.483 Mariner diganti479 Sage karena ornamen sumber wajib mengembalikan404.

Scope terbaru menggantikan rencana 30 tema wedding sebelum ada pemasangan dari rencana itu. Batch002 berisi ID513–504 Khitanan dan503,502,501,500,498,497,496,495,494,493 Aqiqah. Tidak beririsan dengan batch-aqiqah-003 atau batch-extra-004.

20 dokumen lengkap;40 pemeriksaan staging390/1440px lulus. Cadangan20 katalog awal dan12 tabel undangan: `storage/app/private/family-template-20261203/baseline.json`.

Koordinasi3 Desember: sesi ini menangani `SourceTemplatePreviewTest.php`, `SourceFamilyTemplateTest.php`, guard kesesuaian dokumen/jenis acara pada importer, dan installer batch002. Tambahan kedua sesi lain dipertahankan. Jumlah keseluruhan mengikuti gabungan batch; jangan mengembalikan katalog ke20/40 menggunakan replace. Dukungan marker owner-field dari sesi aqiqah sudah terbaca dan tidak dihapus.

Status: **TERPASANG DAN TERVERIFIKASI**,20 baris batch002 ditambahkan dengan append. Receipt awal menunjukkan60 gabungan; setelah append sesi aqiqah, gabungan80.20 baris awal, seluruh baris sesi lain saat pemasangan, dan12 tabel undangan tetap.

Perbaikan review: jangan menghapus isi ucapan_pembuka_cli saat personalisasi. Marker spesifik pada10 dokumen Khitanan mengikat orang tua dan menghapus urutan kelahiran contoh; salam, subtitle dan body edit pengguna dipertahankan. `scripts/annotate-family-source-identities.cjs` adalah langkah sesudah capture ulang. Kelas bersama diperbarui terarah untuk menjaga seluruh intro milik batch lain juga.

Koordinasi temuan kompatibilitas16:55: perubahan REGIONS intro bersama ke ucapan_pembuka_cli membuat preview terpasang521 kehilangan salam (browser source text gagal), walaupun53 tesPHP lulus karena membangun metadata baru. Batch001 harus mempertahankan pemetaan intro sebelumnya; sesi ini menyelaraskan kompatibilitas dan menguji data katalog yang benar-benar terpasang. Jangan mengganti semua baris katalog atau undangan lama untuk menyelesaikannya.

Penyelarasan: metadata `source_region_version:2` hanya pada20 dokumen batch002 mengaktifkan pemetaan intro baru yang terpisah dari cover. Dokumen tanpa penanda tetap memakai pemetaan lama, menjaga blok tersimpan001/003/004. Metadata versi dan marker tidak mengubah teks/tampilan sumber atau baris katalog sesi lain. Sesi lain dapat mengadopsi versi2 dengan pengujian metadata/blok katalog sendiri; jangan mengubah query global tanpa kompatibilitas.

Data awal blok002 diperbarui melalui `scripts/refresh-family-template-defaults.php --apply` agar cocok dengan pemetaan v2. Backup `rows-before-region-v2.json` dan receipt `region-v2-installed.json` berada di direktori cadangan002;60 baris katalog lain dan12 tabel undangan tidak berubah. Marker orang tua anak juga menggunakan secondary_name dari metadata keluarga ketika bride_parent kosong, sesuai formulir pembuatan undangan.

## Hasil akhir

- 56 tes PHP /11.245 assertions lulus memakai SQLite terisolasi.
- 44 pemeriksaan preview terpasang lulus:20 tema002 +520/521, masing-masing390/1440px. Teks sumber, pembukaan, musik, gambar lokal, lebar halaman, tanpa request eksternal/errorJS.
- 80 template terpasang: apply/style parity/edit/save dan rollback lulus. Semua80 komposisi dari blok database cocok dengan teks sumber.
- 20 katalog/dokumen sumber awal dan fingerprint12 tabel undangan tetap;13 undangan pengguna tidak berubah.
- Navigasi tab baru, pembukaan keyboard, jeda/error audio dan lima tes interaksi sumber lulus. Pint dan pemeriksaan PHP/JS lulus.
- Peninjau read-only mengonfirmasi seluruh temuan material selesai; probe SELECT pada513 membuktikan greeting tersimpan tetap tampil setelah pembaruan.

Bukti: `storage/logs/template-family-*-final.log`, `storage/logs/template-family-navigation.log`, `storage/logs/template-family-interactions.log`, `storage/app/indoinvite-research/source-validation/report.json`. Staging awal: `family-validation/`. Thumbnail002 adalah PNG aktual dari preview yang diperiksa. Perubahan hanya pada proyek lokal; bukan deployment Rumahweb. Batas aset sumber tetap tercatat pada INDOINVITE-BATCHES.md; tidak mengklaim identik piksel100%.
