# invitehub

Aplikasi undangan digital Invite Hub dengan Laravel 12, PHP 8.2+, dan MySQL/MariaDB. Source, katalog 270 template, 38 tema Adat provinsi, foto contoh, ornamen, font, musik, dan video lokal disertakan di repo. Aset sekitar 1,5 GB; clone pertama dan build pertama membutuhkan waktu.

## Clone lalu jalankan

Cara tanpa menyiapkan PHP, Composer, database, atau .env secara manual: pasang dan jalankan **Docker Desktop dengan Docker Compose**, lalu:

```bash
git clone https://github.com/Wahyutri007/invitehub.git
cd invitehub
docker compose up --build -d
docker compose logs -f app
```

Tunggu pesan **InviteHub siap**, lalu buka **http://127.0.0.1:8080/install.php** untuk membuat akun Super Admin pertama. Tidak ada password admin bawaan. Installer terkunci otomatis setelah admin dibuat.

Build memasang dependency dari composer.lock. Startup menunggu MySQL sehat, membuat APP_KEY acak yang disimpan di volume privat, menjalankan seluruh migrasi berurutan, dan mengisi katalog. Database dan unggahan memakai volume, sehingga tetap tersimpan ketika container dibuat ulang. .env lokal, data pelanggan, log, dan backup privat tidak dikirim ke GitHub.

```bash
docker compose stop
docker compose up -d
```

Konfigurasi Compose ditujukan untuk pemakaian lokal di 127.0.0.1. Database tidak membuka port ke host. Jangan memakai konfigurasi lokal ini langsung sebagai konfigurasi production.

## Laragon / PHP dan MySQL yang sudah terpasang

Prasyarat: PHP 8.2+ dengan pdo_mysql, mbstring, dom/xml, fileinfo, openssl, gd, zip; Composer 2; MySQL 8+ atau MariaDB yang aktif.

```bash
git clone https://github.com/Wahyutri007/invitehub.git
cd invitehub
composer start
```

Perintah tersebut memasang dependency, membuat .env jika belum ada, membuat database invitehub jika belum tersedia, mengisi APP_KEY jika kosong, menjalankan migrasi dan seeder, lalu menyalakan aplikasi pada http://127.0.0.1:8080. Default koneksi sesuai Laragon: 127.0.0.1:3306, root, tanpa password. Bila server Anda memiliki kredensial lain, isikan koneksi tersebut pada .env atau gunakan cara Docker di atas.

Untuk menyiapkan tanpa menyalakan server, gunakan composer setup. Instalasi ulang tidak mengganti APP_KEY yang sudah terisi, tidak memakai migrate:fresh, dan tidak menghapus data undangan.

## Migrasi dan katalog

Laravel menjalankan migration berdasarkan timestamp nama berkas. Urutan aktif ada di database/migrations:

1. Baseline skema dan data dasar aplikasi.
2. Pengaturan verifikasi email lokal.
3. Struktur editor dan komponen.
4. Media template.
5. Media video pembuka.
6. Hadiah dan konfirmasi hadiah.
7. Adopsi skema runtime terbaru, termasuk payout, memakai helper skema yang sama dengan aplikasi.

SQL di database/archive adalah riwayat, bukan berkas yang harus diimpor manual. Migrasi adopsi runtime terakhir bersifat forward-only karena tabelnya dapat berisi data keuangan yang sudah ada.

```bash
php artisan migrate:status
php artisan app:install --no-interaction
```

Seeder mengisi batch di resources/catalog dan koleksi Adat dari config/adat.php. Slug tetap stabil; ID database dibuat pada instalasi masing-masing. Pencarian tersedia di /design, termasuk /design?category=adat. Tidak perlu mengunduh ulang aset dari situs referensi atau menjalankan script capture/generator untuk memakai template.

## Verifikasi

```bash
php artisan test --no-ansi
composer validate --strict
```

PHPUnit memakai SQLite in-memory agar tes tidak menyentuh database aplikasi. Migrasi MySQL diperiksa terpisah pada database baru. Browser checks memakai Playwright sesuai script di tests; runtime browser lokal pengembang tidak menjadi dependency aplikasi.

Frontend aplikasi memakai aset lokal di public/assets. Node/Vite tidak diperlukan untuk menjalankan tampilan undangan dan dashboard yang disertakan. Vite hanya diperlukan bila mengembangkan entrypoint resources/css/app.css dan resources/js/app.js.

## Data dan integrasi

Mode awal memakai email log dan integrasi pembayaran yang belum diaktifkan. SMTP, payment gateway, dan layanan eksternal memerlukan akun serta kredensial milik pengelola ketika hendak digunakan. Jangan memasukkan .env atau data pelanggan ke repo.

Untuk production, arahkan document root ke public, gunakan konfigurasi database/HTTPS/server sendiri, APP_ENV=production, APP_DEBUG=false, dan nonaktifkan INSTALLER_ENABLED setelah membuat admin. Simpan APP_KEY dan backup database agar data terenkripsi tetap dapat dibaca.

Asal aset dan penamaan budaya tercatat di manifest aset dan docs/ADAT-PROVINSI.md. Berkas lisensi dan provenance yang ada tetap disertakan.
