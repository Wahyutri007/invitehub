# Studio Nusantara

Di Editor Undangan atau Template Studio, buka **Komponen > Studio Nusantara**.

1. Pilih provinsi. Gambar preview memperlihatkan bangunan atau lanskap yang akan dipakai.
2. Pilih warna dan gerakan. **Terapkan gaya** mengganti latar, ilustrasi, tipografi, serta gerakan seluruh bagian tanpa mengubah urutan komponen. Teks adat opsional mengganti subjudul cover.
3. **Generate susunan komponen** menyusun undangan dari pilihan komponen. Isi komponen yang masih dipilih dipertahankan; Undo mengembalikan perubahan.
4. Tombol **+ Bangunan / ikon daerah**, **+ Lapisan awan**, dan **+ Daun di depan** menambahkan aset ke komponen terpilih. Klik aset di canvas untuk mengubah posisi, ukuran, opacity, atau menggantinya. Foto dan musik tetap tersedia melalui panel editor.
5. Periksa indikator simpan dan Preview sebelum publikasi.

38 provinsi memakai ilustrasi yang berbeda, termasuk Rumah Gadang, Ampera, Rumah Bolon, Gedung Sate, Candi Bentar, Tongkonan, Honai, dan Raja Ampat. Cover dan penutup mempunyai lapisan langit, landmark, awan, daun, serta bunga. Bagian isi memakai siluet daerah. Ilustrasi merupakan interpretasi vektor; satu pilihan ikon daerah tidak mewakili semua kelompok adat dalam provinsi.

Gerak bangunan memakai reveal lembut; awan dan daun bergerak dengan kecepatan berbeda. Transisi terjadi di bagian yang sedang dibaca, tanpa menutupi seluruh layar. Mode lembut, tanpa animasi, dan preferensi reduced motion didukung.

Katalog pilihan sekarang memakai batch IndoInvite lokal; lihat [status dan kelanjutan batch](INDOINVITE-BATCHES.md). Generator 450 template Nusantara beserta aset historis tetap tersedia untuk undangan lama dan pengujian. Seeder berikut memasang **batch katalog baru**, bukan mengembalikan pilihan lama:

`php artisan db:seed --class=InvitationTemplateCatalogSeeder --force`

Sumber ilustrasi dan manifest ada di `public/assets/images/nusantara`. Untuk menghasilkan ulang PNG/SVG: `npm install --prefix storage/app/visual-tools @resvg/resvg-js`, lalu `node scripts/generate-regional-art.cjs`. Aset publik tidak menggunakan gambar dari Viding.

Validasi: `php artisan test`, `node --test tests/nusantara-builder.test.cjs`, `php artisan view:cache`. Pemeriksaan Chrome mobile dan desktop: install Playwright di `storage/app/visual-tools`, lalu jalankan `node tests/regional-browser.cjs` dengan server lokal port 8000. Jika ID database berbeda, atur SUMBAR_TEMPLATE_ID dan SUMSEL_TEMPLATE_ID. CHROME_PATH dapat mengubah executable browser.
