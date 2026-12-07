# Akad Digitech — pembagian sesi

Sesi lanjutan IndoInvite006 menerima permintaan baru:20 tema nikah dari `https://inv.akaddigitech.id/katalog-undangan/`, harus berbeda dari sesi sebelah.

Batch001 Akad sudah dikerjakan sesi lain. Sesi ini **tidak mengambil** ID8916,5379,5923,6051,10929,10930,10932,10700,21137,21138,21139,21140,2391,2319,2212,15527,4919,5045,5180,5245 (Menikah, Premium01/03/04, AdatBanjar/Dayak/Melayu/Palembang, Flower1–4, LuxuryWarm/Cool/Monochrom, Nura01, Elegant01–04).

Pemilik menyetujui **12 sisa tema Akad saja** setelah diklarifikasi bahwa katalog berisi32 tema nikah dan20 sudah menjadi batch001. Sesi ini mengambil MotionCastleBlue/Green, MotionChina/Cocoa, LuxuryMamba04, Basic01–04, Nura02–04. Metadata `resources/catalog/akaddigitech/batch-002.json`; inventaris/bukti terisolasi pada `storage/app/akaddigitech-research/batch-002/`. Jangan ambil12 tema ini di sesi lain.

Dukungan provider, markup/runtime Akad dan kartu katalog pada kelas bersama tetap ditangani sesi001; jangan saling menimpa. Sesi002 mempertahankan perbaikan pemuatan gaya per-template pada baseStyles yang sudah diteruskan dengan provider-qualified key oleh sesi001. Tidak mengambil NonWedding atau versi ID beda dari desain yang sama.

Sesi002 menambah dukungan atribut AOS pada observer runtime Akad yang sudah ada: tema Motion menggunakan data-aos, tanpa dukungan ini isi tetap transparan. Regresi browser tests/akaddigitech-motion.cjs sudah mereproduksi gagal sebelum perbaikan. Tidak mengganti fungsi runtime001 lain. Stylesheet AOS sudah dilokalkan ke head; link remote duplikat pada body002 dibuang.

IndoInvite006 sudah terpasang:20 tema baru;40 staging dan40 native preview terkonfirmasi;20 apply/edit/save rollback;61 tes lama lulus sementara tes RED providerAkad001 saat itu masih dikerjakan. Seluruh140 baris katalog/dokumen sebelumnya serta12 tabel undangan tetap. Snapshot/receipt `storage/app/private/wedding-batch006-20261203/`. Server utama yang benar untuk pemeriksaan berikutnya: `http://127.0.0.1:8000`.

Sesi002 selesai memasang12 tema: ID database5840?5851; total32 Akad dan172 template aktif gabungan/192 tersimpan. Audit180 baris dan180 dokumen lama identik;12 tabel undangan tetap. Rincian AKADDIGITECH-002.md. Tambahan bersama hanya observer animasi AOS/elemen tertunda, preferensi gerakan CSS, dan binding kalender bertanda data-source-calendar pada SourceTemplatePreview; dukungan provider lainnya tetap milik001. Empat temuan review personalisasi sudah ditutup dengan regresi dua acara berbeda.
