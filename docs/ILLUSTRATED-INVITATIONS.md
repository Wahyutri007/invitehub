# Ilustrasi, galeri, dan Our Story — Codex-9

Permintaan4 Desember2026: ganti seluruh foto orang/galeri yang sudah digunakan dengan ilustrasi original baru. Pemilik secara eksplisit meminta langsung eksekusi tanpa cadangan. Tidak membuat snapshot/backup baru dan tidak mengubah data RSVP, nama, acara, rekening, atau isi cerita.

Sesi ini memiliki kelas presentasi InvitationIllustrations/InvitationSections, aset illustrated-invitations, view komponen galeri/story, skrip dan tes illustrated-invitations. Integrasi pada view wedding/index, public/template-preview, public/source-template-preview, shared/design-card, shared/design-catalog dan public/landing/hero. Foto hero dan social-share ikut memakai ilustrasi. Tidak mengubah kelas provider/runtime/capture/batch001/003. Dokumen sumber impor dan baris katalog tetap utuh agar installer sesi lain tidak bentrok.

Arah: ilustrasi3D original pasangan Indonesia, foto galeri tiga adegan dengan karakter konsisten; anak/keluarga untuk acara keluarga. Galeri bertumpuk bergeser kiri-kanan otomatis, swipe, panah, penghitung dan jeda; berhenti saat tidak terlihat, fokus, hover atau reduced-motion. Our Story memakai foto ilustrasi, judul, tanggal yang benar-benar ada dan paragraf berurutan; tetap membaca format editor judul|cerita, serta tanggal|judul|cerita.

Referensi dibaca melalui browser: https://weddingniadanroni.my.id/. Referensi memiliki galeri photo-deck otomatis dan grid Gallery of Love, tanpa bagian Our Story pada halaman yang tersedia. Pola susun foto dipakai sebagai acuan, kode/aset situs tidak disalin.

Semua perubahan foto dilakukan pada lapisan tampilan. Tidak menghapus aset yang mungkin dipakai sesi lain. Thumbnail baru disimpan terpisah dan dipakai oleh kartu katalog tanpa mengubah baris database.

Status selesai: delapan ilustrasi WebP original (~1,05 MB), 192 thumbnail baru, galeri otomatis dan timeline cerita sudah terintegrasi. Lokasi aset dan seluruh prompt: `docs/references/illustrated-invitations-assets-2026-12-04.json`. Our Story hanya menampilkan cerita/tanggal yang tersedia; tidak mengarang riwayat pasangan.

Penggantian juga mencakup foto lama yang sudah tersimpan, termasuk cover, gambar bagikan dan background galeri. `config/invitation-illustrations.php` berisi 24 hash path foto yang dipilih; tidak menyimpan salinan foto atau record undangan. Background ilustrasi/tekstur dan ornamen yang diperiksa tetap dipertahankan. Unggahan baru melalui workspace sesi lain tetap dapat digunakan. Integrasi `InvitationMediaLayout` dan deteksi unggahan baru dari sesi tersebut dipertahankan.

Verifikasi akhir:

- Browser: 192/192 template aktif lulus, tidak meminta foto lama yang diinventarisasi, tidak ada aset/gambar rusak, error JavaScript, atau overflow horizontal. 183 template memiliki galeri baru dan 27 memiliki timeline dari cerita yang tersedia. Laporan: `storage/app/illustrated-invitations/validation/catalog-results.json`.
- Browser HP390px dan desktop1440px: autoplay, jeda, panah, swipe, lightbox, kembalinya fokus, foto tunggal, galeri tersembunyi dan reduced-motion lulus. Provider IndoInvite, OurWedding modern/legacy, Akad dan acara aqiqah juga diuji langsung.
- Suite fitur terkait: 55 tes / 270 assertion lulus; lihat `storage/logs/illustrated-invitations-focused-final.log`. Pint untuk file PHP milik fitur ini dan syntax JavaScript lulus. Kontrol galeri dan kartu cerita memakai latar terang dengan teks gelap supaya terbaca pada tema terang maupun gelap.
- Suite seluruh proyek: 143 lulus, satu gagal karena `resources/catalog/ourwedding/batch-001.json` belum tersedia pada pekerjaan sesi lain. Tidak membuat berkas palsu atau mengubah tes provider tersebut. Pemeriksaan format seluruh workspace juga menemukan file lama/sesi lain yang belum mengikuti Pint; hanya file fitur ini diformat.
- Membersihkan 26 stylesheet turunan milik fitur ini yang sudah tidak dirujuk (~3,62 MB); 20 stylesheet yang dipakai tetap ada. Tidak menghapus aset sumber bersama dan tidak membuat cadangan.

Audit read-only terhadap baseline batch002: seluruh baris katalog lama dan 194 dokumen sumber lama tetap sesuai hash. Fingerprint tabel undangan baseline lama sudah berbeda karena ada tambahan undangan/data selama sesi lain bekerja; fitur ini tidak melakukan penulisan database dan tidak mengembalikan data sesi lain ke baseline lama.
