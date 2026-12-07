# Tambahan 20 tema pernikahan — batch 007

Status: terpasang dan terverifikasi. Semua tambahan pada batch ini adalah tema pernikahan.

Impor menambahkan 20 tema: 100 menjadi 120 tema aktif. Total aplikasi pada pemeriksaan terakhir: 140 tema aktif. Tema yang sudah ada tidak diganti atau dinonaktifkan. Pemeriksaan ulang terhadap backup memastikan seluruh 120 baris katalog lama dan 12 tabel data undangan tetap sama.

ID dipilih setelah memeriksa seluruh batch katalog serta reservasi sesi lain, termasuk batch 006. Tidak ada ID sumber yang beririsan.

Sumber: [katalog contoh pernikahan IndoInvite](https://indoinvite.com/hasil/1952?contoh=1).

| ID sumber | Tema | ID katalog aplikasi |
| --- | --- | --- |
| [377](https://indoinvite.com/s/1952/undangan/377?contoh=1) | Fantasy-Spring | 5756 |
| [373](https://indoinvite.com/s/1952/undangan/373?contoh=1) | Formal-White | 5757 |
| [370](https://indoinvite.com/s/1952/undangan/370?contoh=1) | Formal-Navy | 5758 |
| [368](https://indoinvite.com/s/1952/undangan/368?contoh=1) | Formal-Gold | 5759 |
| [367](https://indoinvite.com/s/1952/undangan/367?contoh=1) | Aesthetic-Flowers | 5760 |
| [344](https://indoinvite.com/s/1952/undangan/344?contoh=1) | Fantasy-Forest | 5761 |
| [343](https://indoinvite.com/s/1952/undangan/343?contoh=1) | Fantasy-World | 5762 |
| [256](https://indoinvite.com/s/1952/undangan/256?contoh=1) | Aesthetic-Classic | 5763 |
| [171](https://indoinvite.com/s/1952/undangan/171?contoh=1) | Super-Gold | 5764 |
| [238](https://indoinvite.com/s/1952/undangan/238?contoh=1) | Aesthetic-White | 5765 |
| [220](https://indoinvite.com/s/1952/undangan/220?contoh=1) | Elegan-Balinese | 5766 |
| [219](https://indoinvite.com/s/1952/undangan/219?contoh=1) | Minimalist-Flower | 5767 |
| [203](https://indoinvite.com/s/1952/undangan/203?contoh=1) | Aesthetic-Formal | 5768 |
| [202](https://indoinvite.com/s/1952/undangan/202?contoh=1) | Formal-One | 5769 |
| [201](https://indoinvite.com/s/1952/undangan/201?contoh=1) | Vintage-Gatsby | 5770 |
| [199](https://indoinvite.com/s/1952/undangan/199?contoh=1) | Aesthetic-Romance | 5771 |
| [197](https://indoinvite.com/s/1952/undangan/197?contoh=1) | Culture-Red | 5772 |
| [196](https://indoinvite.com/s/1952/undangan/196?contoh=1) | Creative-Midnight | 5773 |
| [179](https://indoinvite.com/s/1952/undangan/179?contoh=1) | Minimalist-Floral | 5774 |
| [178](https://indoinvite.com/s/1952/undangan/178?contoh=1) | Bali-Night | 5775 |

## Pemeriksaan

- 17 tes katalog lulus, 321 assertions; database pengujian SQLite terpisah.
- 40 pemeriksaan preview sebelum impor dan 40 pemeriksaan preview aplikasi: 20 tema pada lebar 390 dan 1440 px. Teks sumber, tombol buka, musik, gambar lokal, lebar halaman, dan JavaScript diperiksa.
- 20 pemeriksaan personalisasi: nama pasangan dan orang tua, judul acara, tanggal, jam, lokasi, dan penggantian foto contoh.
- 140 baris tema terpasang diperiksa untuk penerapan, kesamaan gaya, dan simpan perubahan; seluruh perubahan pengujian dibatalkan dengan rollback.
- Jumlah aktif dari database sesuai dengan paginator aplikasi; seluruh baris katalog lama dan sidik data 12 tabel undangan sesuai backup.

## Catatan sumber dan data

Pandora-Nature (254) diganti dengan Super-Gold (171) karena ornamen utama sumber `pandora-nature/flower2-pria.png` mengembalikan HTTP 404. Bali-Night (178) memakai ornamen `myevent.id/master/images/ornament-leaf2.png` yang ditemukan pada sumber, diperiksa tersedia, lalu disimpan lokal.

Penanda jam dan lokasi ditambahkan pada beberapa struktur acara lama. Pada Creative-Midnight (196), tanggal dan jam yang semula berbagi elemen diberi span terpisah agar keduanya dapat diperbarui. Teks dan tampilan contoh tetap dipertahankan.

Beberapa aset sumber (`patern.jpg`, font `icomoon`, `hourglass.svg`, dan logo bank Mestika) mengembalikan 404/500 saat diambil. Referensi yang gagal dibuang saat impor. Catatan lengkap ada pada `source-html/stylesheet-failures-*.json` di folder bukti lokal; elemen tersebut membatasi kesesuaian piksel dengan sumber.

## Berkas

- Manifest: [indoinvite-wedding-extra007-2026-12-03.json](references/indoinvite-wedding-extra007-2026-12-03.json).
- Metadata katalog: [batch-wedding-extra-007.json](../resources/catalog/indoinvite/batch-wedding-extra-007.json).
- Dokumen preview: `resources/catalog/indoinvite/previews/<id>.json`.
- Thumbnail: `public/assets/images/indoinvite/previews/theme-<id>.webp`.
- Bukti lokal: `storage/app/indoinvite-research/wedding-extra007/` (`installation.json`, `final-audit.json`, `validation.json`, `installed-validation/report.json`, screenshot, dan contact sheet).
- Backup sebelum impor: `D:\laragon\www\template-undangan\storage\app/private/template-catalog-backups/20261203-192908-wedding-extra007-2e05669e.json`.
