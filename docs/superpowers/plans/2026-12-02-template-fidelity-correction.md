# Koreksi kesesuaian template IndoInvite

Permintaan terbaru menggantikan keputusan lama yang menganggap rekonstruksi 13 blok seragam sudah selesai. Fokus pada 20 sumber pertama; 20 sumber batch kedua dan seluruh undangan tersimpan dipertahankan.

Penyebab terverifikasi: importer memaksakan 13 blok dan konten default untuk setiap sumber; capture memakai nomor kelas seperti `.box-5` sebagai identitas semantik, padahal pada tema lain kelas itu adalah hadiah/venue, bukan acara. Hero setelah pembukaan tidak direkam. Bingkai foto sengaja difilter, sehingga profil dan foto sampul kehilangan komposisi asli. Pengujian sebelumnya memeriksa ketersediaan aset/overflow, bukan kecocokan struktur sumber.

- [ ] Capture berdasarkan penanda isi, urutan DOM, hero dan bingkai foto; uji contoh struktur yang nomor kelasnya berbeda.
- [ ] Impor urutan/bagian yang teramati dan komposisi foto/teks, dengan data dan formulir lokal tetap tersambung pada editor.
- [ ] Capture ulang dan periksa 20 pertama, pasang dengan backup dan verifikasi data undangan tidak berubah.
- [ ] Uji sampul, isi sesudah buka, edit/simpan, desktop/HP, lalu catat perbedaan yang masih teramati tanpa klaim 100% yang belum dibuktikan.

Workspace: `D:/laragon/www/template-undangan`, dibuka di VS Code atas permintaan pengguna. Database aktual memuat 40 template impor. Tidak membuat/reset worktree atau commit perubahan lama.
