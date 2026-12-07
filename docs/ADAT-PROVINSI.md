# Koleksi Adat Provinsi

Koleksi ini berisi 38 tema pernikahan dengan satu fokus adat per provinsi. Nama adat, provinsi, bangunan, tekstil, dan sebutan setempat dapat dicari di kategori `adat`. Pilihan fokus ini tidak berarti setiap provinsi hanya memiliki satu adat.

Versi keempat mengikuti kualitas komposisi [undangan Chania–Roni](https://weddingniadanroni.my.id/) dan preview lokal `5889` (The Balinese Heritage): arsitektur daerah yang besar, tekstil dengan tekstur, ukiran, bunga berlapis, nama yang tetap berupa teks, dan foto pelanggan yang terpisah dari ornamen. Seluruh 38 PNG transparan baru berada di `public/assets/images/adat/scenic-v4`. Bingkai vektor versi ketiga dan bingkai versi kedua tidak digunakan oleh renderer versi ini.

Aset merupakan ilustrasi orisinal yang dibuat dengan image_gen, bukan foto dokumentasi atau reproduksi persis benda pusaka. Manifest publik mencatat fokus adat, unsur visual, dimensi, SHA256, dan rujukan budaya setiap aset. Prompt dan asal berkas generator disimpan secara privat di `storage/app/private/adat-art-direction-20261207/records`. Foto, nama, rekening, dan data tamu dari referensi tidak disalin.

| Provinsi | Fokus adat | Unsur visual pada template |
| --- | --- | --- |
| Aceh | Aceh | Rumoh Aceh · Pinto Aceh · Songket Aceh |
| Sumatera Utara | Batak Toba | Rumah Bolon · Ulos · Ukiran gorga |
| Sumatera Barat | Minangkabau | Rumah Gadang dan gonjong · Pucuk rebung · Songket Minangkabau |
| Riau | Melayu Riau | Selaso Jatuh Kembar · Pucuk rebung Melayu · Songket Melayu Riau |
| Kepulauan Riau | Melayu Kepulauan | Beranda rumah Melayu · Songket Melayu · Ukiran kayu pesisir |
| Jambi | Melayu Jambi | Kajang Lako · Batik angso duo · Ukiran kayu Jambi |
| Sumatera Selatan | Palembang | Rumah Limas · Songket lepus · Ukiran kayu Palembang |
| Bengkulu | Melayu Bengkulu | Bubungan Lima · Besurek floral · Ukiran beranda |
| Lampung | Lampung Pepadun | Nuwo Sesat · Tapis · Siger Pepadun |
| Kepulauan Bangka Belitung | Melayu Bangka Belitung | Rumah panggung Melayu · Tenun cual · Ukiran beranda |
| DKI Jakarta | Betawi | Rumah Kebaya · Gigi balang · Ukiran pagar Betawi |
| Banten | Baduy | Sulah Nyanda · Tenun Baduy · Anyaman bambu |
| Jawa Barat | Cirebon | Arsitektur Kasepuhan · Awan mega mendung · Batik Cirebon |
| Jawa Tengah | Jawa Surakarta | Pendopo Joglo · Batik parang · Ukiran jati Surakarta |
| DI Yogyakarta | Jawa Yogyakarta | Pendopo Joglo · Kawung · Ukiran jati Yogyakarta |
| Jawa Timur | Madura | Tanean Lanjhang · Batik Madura · Ukiran pintu kayu |
| Bali | Bali | Candi bentar · Penjor · Prada dan poleng |
| Nusa Tenggara Barat | Sasak | Lumbung Sasak · Songket Sasak · Bale Tani |
| Nusa Tenggara Timur | Sumba | Uma Mbatangu · Tenun ikat Sumba · Rumbai hinggi |
| Kalimantan Barat | Dayak Kanayatn | Rumah Radakng · Ukiran Kanayatn · Anyaman rotan |
| Kalimantan Tengah | Dayak Ngaju | Huma Betang · Benang bintik · Batang garing |
| Kalimantan Selatan | Banjar | Bubungan Tinggi · Sasirangan · Ukiran kayu Banjar |
| Kalimantan Timur | Dayak Benuaq | Lamin Benuaq · Ulap doyo · Anyaman rotan |
| Kalimantan Utara | Tidung | Baloy Tidung · Ukiran kayu Baloy · Tekstil hijau laut |
| Sulawesi Utara | Minahasa | Walewangko · Tenun Bentenan · Tangga kayu berpasangan |
| Gorontalo | Gorontalo | Dulohupa · Sulam karawo · Ukiran beranda |
| Sulawesi Tengah | Kaili | Souraja · Tenun Donggala · Ukiran kayu Kaili |
| Sulawesi Barat | Mandar | Boyang · Lipa saqbe · Ukiran kayu Mandar |
| Sulawesi Selatan | Toraja | Tongkonan · Ukiran pa'ssura · Tenun Toraja |
| Sulawesi Tenggara | Buton | Kamali Malige · Tenun Buton · Balkon kayu bertingkat |
| Maluku | Ambon | Baileo · Flora cengkih · Anyaman serat |
| Maluku Utara | Ternate | Kedaton Ternate · Flora pala dan cengkih · Ukiran kayu |
| Papua | Sentani | Rumah panggung Sentani · Lukisan kulit kayu khombouw · Anyaman serat |
| Papua Barat | Arfak | Mod Aki Aksa · Rumah Kaki Seribu · Anyaman serat Arfak |
| Papua Barat Daya | Moi | Rumah Kambik Moi · Anyaman serat · Ukiran kayu |
| Papua Tengah | Mee | Ema Owaa · Anyaman noken · Serat alam |
| Papua Pegunungan | Dani | Honai · Anyaman noken · Atap ilalang |
| Papua Selatan | Asmat | Rumah Jew · Ukiran kayu Asmat · Anyaman serat |

`config/adat.php` menentukan fokus dan palet. `config/adat-identities.php` menentukan penjelasan dan sebutan pencarian. Kartu katalog menampilkan nama gaya, unsur ornamen, dan rincian “Tentang adat dan ornamen” yang dapat dibuka melalui keyboard. Contoh pencarian: `Padang songket`, `batak sumatra utara`, `Kanekes`, `Tanean Lanjhang`, `Souraja`, `Lamin Benuaq`, `Karawo`, dan `Kambik`.

Fokus campuran yang sebelumnya terlalu luas telah diperjelas: Benuaq, Kaili, Ambon, Ternate, Moi, Dani, dan Asmat. Kambik, Baileo, dan Jew dipakai sebagai inspirasi warisan arsitektur; template tidak mengklaim bangunan tersebut merupakan tempat atau perlengkapan ritual pernikahan. Bunga adalah unsur dekorasi undangan. Penjelasan tidak menambahkan makna adat yang tidak didukung rujukan.

Rujukan rinci tersedia per aset pada manifest. Contoh sumber yang diperiksa: [Rumah Bolon](https://www.indonesia.travel/id/id/travel-ideas/heritage/rumah-bolon), [megamendung, parang dan kawung](https://www.indonesia.travel/id/id/travel-ideas/culture/batik-jawa), [benang bintik Ngaju](https://visit.kalteng.go.id/benang-bintik/), [Lamin Benuaq dan ulap doyo](https://disdik.kutaibaratkab.go.id/kebudayaan/upt-tbs), [Souraja Kaili](https://palukota.go.id/banua-oge/), [Baileo Ambon](https://ejournal.brin.go.id/kapata/article/view/11600), [Ema Owaa Mee](https://ojs.lppmunvic.ac.id/index.php/jmace/article/view/4), dan [Jew Asmat](https://papuaselatan.go.id/berita/gubernur-apolo-safanpo-hadiri-peresmian-rumah-adat-jew-di-kampung-syuru).

Nama, foto, jadwal, galeri, rekening, dan ucapan tetap memakai data pemilik ketika template diterapkan. Pengayaan katalog memakai slug yang sudah ada tanpa pemasangan ulang atau perubahan data undangan. Foto contoh pasangan dan mempelai merupakan tokoh dewasa fiktif yang dibuat khusus; busananya netral dan tidak diklaim sebagai busana adat. Font Bodoni dan musik contoh tetap lokal.

Pemeriksaan menggunakan PHP yang terpasang dan SQLite terisolasi:

```powershell
$env:DB_CONNECTION='sqlite'
$env:DB_DATABASE=':memory:'
$env:APP_URL='http://127.0.0.1:8017'
$env:BASE_URL='http://127.0.0.1:8017'
php artisan test --filter=Adat --no-ansi --do-not-cache-result
node tests/adat-reference-fidelity.cjs
node tests/adat-identity-browser.cjs
```

Browser memakai port undangan `8017`; `INVITATION_BASE_URL` dapat menyesuaikannya. Pemeriksaan pertama mencakup 390/1440 piksel pada semua tema serta layar 320 dan lanskap pendek untuk tujuh contoh. Pemeriksaan kedua mencakup 38 aset, transparansi area nama/foto, posisi foto, serta pencarian dan rincian katalog pada HP/desktop. Preview RSVP diuji tanpa mengirim data. Thumbnail diperbarui dari pembukaan yang benar-benar dirender; tidak perlu menjalankan installer untuk mengganti ornamen.

Cadangan sumber sebelum revisi, perbandingan referensi, contact sheet, screenshot hasil, dan laporan pemeriksaan versi keempat disimpan di `storage/app/private/adat-art-direction-20261207/`. Bukti browser responsif dan thumbnail ada di `storage/app/adat-fidelity/qa`. Aset lama tetap tersedia sebagai riwayat, tetapi tidak menjadi fallback renderer. Perubahan ini belum dipublikasikan ke hosting.
