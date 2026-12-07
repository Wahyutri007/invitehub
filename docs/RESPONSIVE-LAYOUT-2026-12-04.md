# Pemeriksaan responsif undangan

Perbaikan 4 Desember 2026 mencakup halaman publik, akun pengguna, admin, dan template undangan aktif. Foto unggahan memakai ukuran yang menampilkan seluruh gambar, diposisikan di tengah, serta dibebaskan dari pemotongan lingkaran, mask, dan clip-path. Bingkai tetap boleh menyisakan ruang ketika rasio foto berbeda. Berkas foto asli tidak dipotong.

## Perbaikan

- Kolom OurWedding berada di tengah pada layar besar. Konten versi lama memakai seluruh lebar kolom, menggantikan aturan bawaan 60%.
- Judul dengan margin negatif, judul khitanan yang panjang, bagian cerita, serta titip hadiah menyesuaikan lebar ponsel kecil.
- Form pengaturan pembayaran admin tidak lagi melebar karena ukuran minimum kolom grid.
- Sampul, galeri, foto profil, dan pembesaran foto memakai containment. Bingkai foto berpola dan pembesaran sampul versi lama tidak lagi memotong gambar unggahan.
- Foto milik pengguna dipertahankan saat tema impor diproses. Sampul OurWedding lama ikut membaca foto pilihan pengguna meski manifest foto sumber tidak lengkap.
- Atribut yang mengandung `&` diproses dengan aman oleh DOM sehingga tidak menyebabkan preview gagal dimuat.

Aturan bersama berada di `public/assets/css/invitation-responsive.css`, `public/assets/js/invitation-responsive.js`, dan `app/Support/InvitationMediaLayout.php`. Semua shell halaman memuat aset versi 2.

## Bukti pemeriksaan

Ukuran layar: 320×568, 375×812, 430×932, 768×1024, 1366×768, dan 1920×1080.

| Pemeriksaan | Hasil |
| --- | --- |
| 192 template aktif / 1.152 ukuran tampilan | Lulus pemeriksaan lebar halaman, batas teks/form, serta posisi kolom yang terdeteksi |
| 34 halaman publik, pengguna, dan admin / 204 ukuran tampilan | Lulus |
| Foto unggahan nyata 1600×400 dan 400×1600, tiga penyedia / 36 keadaan sampul dan isi | Lulus; gambar termuat, tidak dipotong, galeri dan lightbox bisa dibuka |
| Bingkai berlubang/polygon dengan padding dan sampul lama dengan pembesaran 1,6× | Regresi direproduksi dahulu, lalu lulus setelah diperbaiki |
| Menu ponsel, menu akun, editor, preview milik pengguna, serta katalog lewat ngrok | Lulus tujuh pemeriksaan browser |
| Tes PHP terfokus | 44 tes, 167 asersi lulus |
| Sintaks PHP/JavaScript dan Pint untuk kelas/tes baru | Lulus |

Laporan tata letak menggabungkan pemeriksaan penuh katalog dengan pemeriksaan ulang 20 tema OurWedding sesudah perbaikan kolom lama. Artefak lokal: `storage/app/responsive-audit/verified-layouts.json`, `application.json`, `photo-layout.json`, dan `ui-smoke.json`. Foto berwarna dengan penanda empat sudut juga diperiksa secara visual. Pengujian otomatis memakai reduced motion; tema bermasalah diperiksa tambahan dengan animasi biasa.

Ini merupakan pemeriksaan tata letak dan interaksi yang disebutkan, bukan verifikasi seluruh fitur bisnis setiap halaman. Satu tes katalog lama, `OurWeddingSourceTemplateTest::test_reserved_twenty_designs_are_unique_local_and_usable_with_owner_data`, tetap gagal karena referensi `resources/catalog/ourwedding/batch-001.json` tidak tersedia. Hal ini terpisah dari perubahan responsif; tes regresi sampul yang baru lulus.

Akun dan unggahan pengujian dibuat terpisah dari data pengguna, lalu dibersihkan setelah pemeriksaan.
