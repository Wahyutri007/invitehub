# Musik undangan

Tab **Foto & musik** menyediakan musik tersimpan, katalog online, serta unggah MP3/M4A/OGG sendiri. File yang diunggah menjadi pilihan aktif dan tersimpan pada undangan pemiliknya. Melepas musik menonaktifkan pemutaran; file tetap bisa dipilih lagi. Validasi audio dan batas penyimpanan mengikuti paket akun.

Katalog Epidemic Sound disiapkan tetapi tidak aktif pada konfigurasi bawaan. Pengguna tetap dapat memakai musik tersimpan dan unggah lagu sendiri. API key hanya digunakan pada server; tautan unduh sementara penyedia tidak dijadikan tautan musik permanen. Lagu penuh yang dipilih dari katalog disimpan ke media lokal setelah validasi ukuran dan MIME. Cuplikan katalog memakai HLS, dengan hls.js 1.7.3 yang disimpan lokal.

## Aktivasi katalog

1. Dapatkan akses API dan perjanjian produksi Epidemic Sound yang mencakup undangan pelanggan pada layanan ini. Akses prototipe saja belum cukup untuk distribusi produksi.
2. Isi konfigurasi server melalui kanal rahasia, bukan percakapan atau repositori:

   ```dotenv
   EPIDEMIC_SOUND_API_KEY=
   EPIDEMIC_SOUND_LICENSED=true
   ```

3. Muat ulang konfigurasi Laravel sesuai proses deployment server. Pastikan HTTPS keluar menuju API/CDN penyedia tersedia dan direktori media dapat ditulis.
4. Dengan akun uji, periksa pencarian, cuplikan, pemilihan lagu penuh, pelaporan pemakaian dan pemutaran URL lokal pada undangan. Pastikan cakupan lisensi dan kebijakan penyimpanan sesuai perjanjian sebelum membuka fitur untuk pelanggan.

Referensi kontrak integrasi: [dokumentasi API resmi](https://developers.epidemicsound.com/docs/api-reference/) dan [autentikasi](https://developers.epidemicsound.com/docs/auth/). Tidak ada akun, pembayaran atau API key produksi yang dibuat oleh perubahan ini.
