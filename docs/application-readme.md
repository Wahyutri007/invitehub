# Adana Wedding

Adana Wedding v6.1.1 berjalan di Laravel 12, PHP 8.2+, dan MySQL/MariaDB. URL lama berakhiran `.php` tetap tersedia agar tautan dan alur aplikasi sebelumnya tidak berubah.

## Instalasi lokal

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

Buka `http://127.0.0.1:8000/install.php` untuk membuat Super Admin pertama, lalu nonaktifkan `INSTALLER_ENABLED` pada `.env`.

## Struktur aplikasi

- `app/Http/Controllers`: controller per modul HTTP beserta logic request tiap halaman/endpoint.
- `app/Models`: model Eloquent untuk tabel domain.
- `app/Services`: orkestrasi response HTTP dan rendering Blade.
- `app/Support`: helper domain lintas fitur, keamanan, billing, pemulihan akun, dan upgrade.
- `config/adana.php`: konfigurasi aplikasi Adana dari `.env`.
- `resources/views`: seluruh tampilan Blade.
- `routes/web.php`: route eksplisit aplikasi dan kompatibilitas URL lama.
- `database/migrations`: migration aktif Laravel.
- `database/schema/adana.sql`: baseline schema yang dijalankan migration.
- `database/archive`: SQL upgrade historis yang tidak dijalankan otomatis.
- `public/assets` dan `public/uploads`: aset serta file publik.

## Verifikasi

```bash
php artisan migrate:status
php artisan route:list --except-vendor
php artisan test
```

Untuk production, arahkan document root web server ke folder `public`, set `APP_ENV=production`, `APP_DEBUG=false`, `FORCE_HTTPS=true`, dan jalankan `php artisan config:cache`.
