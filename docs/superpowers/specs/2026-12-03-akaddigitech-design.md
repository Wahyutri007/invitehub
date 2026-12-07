# Tambahan Akad Digitech dan kartu preview

Permintaan: tambahkan 20 undangan pernikahan dari katalog publik Akad Digitech dan gunakan kartu preview sesuai gambar pengguna. Pertahankan seluruh tema serta data undangan yang sudah ada.

Kartu untuk 20 tema baru menggunakan gambar mockup persegi dari sumber, wadah putih bersudut membulat, judul biru, serta tombol Preview dan Gunakan yang tetap terhubung ke aplikasi. Tata letak empat kolom pada desktop, dua pada tablet, satu pada HP. Pengguna menegaskan fokus 20 tema ini dahulu; perubahan tema lama serta penyalinan seluruh katalog sumber dikerjakan kemudian. Harga dan hak akses mengikuti paket aplikasi.

Pendekatan: simpan markup, CSS, font, gambar, dan musik sumber secara lokal, dengan ruang nama `akaddigitech` agar ID tidak bertabrakan dengan IndoInvite. Gunakan renderer sumber dan editor yang sudah ada. Jangan menanam iframe website sumber atau meneruskan form/analitik ke website sumber. Interaksi buka, navigasi, musik, galeri, RSVP, dan hadiah memakai runtime lokal.

Alternatif gambar saja atau iframe sumber tidak memenuhi kebutuhan tema yang dapat dipakai dan diedit. Penyalinan menjadi blok generik menghilangkan tata letak sumber. Aset dan struktur sumber menjadi acuan utama; kesesuaian tampilan diperiksa pada ukuran layar yang sama. Selisih yang masih ada dilaporkan, tanpa klaim 100% sebelum ada bukti.

Pilihan sumber saat ini: Menikah, Premium 01/03/04, Adat Banjar/Dayak/Melayu/Palembang, Flower 1/2/3/4, Luxury Warm/Cool/Monochrom/Mamba, Elegant 01/02/03/04. Pilihan berdasarkan tautan katalog yang diamati pada sesi ini.

Verifikasi: tes penyedia baru dan kompatibilitas IndoInvite, normalisasi editor, personalisasi data pemilik, aset lokal, preview HP/desktop, kartu dan tautan, serta impor transaksional yang mempertahankan katalog/data lama. Database uji SQLite terpisah dari database aplikasi.
