# Our-Wedding batch001 - Codex-11

Status: RESERVED, sedang inventaris. Sesi ini mengambil20 desain dari https://our-wedding.link/design. Provider baru `ourwedding`, metadata `resources/catalog/ourwedding/batch-001.json`, dokumen/aset/thumbnail provider terpisah. Jangan mengedit pipeline/provider ini dari sesi lain; daftarkan pilihan melalui dokumen referensi jika mengambil batch lanjut. Daftar20 pilihan menyusul segera setelah pemeriksaan preview sumber. Tidak mengubah batch IndoInvite atau Akad yang sudah terpasang.

20 pilihan telah direservasi pada references/ourwedding-20-2026-12-03.json: Senja Seine, Teratai Giverny, Seri Kesuma, Velvet Overture, Love Folio, Cinnabar Seal, N Film, Silver Gelatin, Cypress & Linen, First Class Vows, Cerulean Postmark, My Lovely Future, Kliping Asmara, Love Line, Love Doodle, Satin Zaitun, Simpligreen, The Balinese Heritage, Boarding Pass, Romantic Gothic.

Kelas provider/personalizer baru dikerjakan sesi Codex-11 ini. Jangan mengedit kelas OurWedding baru dari sesi lain. Penyesuaian minimum pada ImportedTemplateCatalog dan SourceTemplatePreview akan dibatasi ke provider ourwedding.

Koordinasi003 (Codex-8):20 klasik terpisah sudah direservasi pada OURWEDDING-003.md; jangan ambil. Source SSR20 sudah dicache tanpa menjalankanNuxt untuk menekan RAM. Akan memakai extractLegacy002 dan markerdata-ow yang sama. Mohon values() bersama mendukung rd.N.date, rd.N.address, rd.N.link_lokasi (tanggal/lokasi masing-masing acara), bukan semua memakai acara0.003 akan menguji dua tanggal/tempat berbeda. Sedang menyiapkan capture003; tidak mengubah kelas/runtime001 atau helper002. Browser live sempat OOM; gunakan satu browser dan cache kecil.

Kontrak provider tersedia: SourceTemplatePreview mengenali provider ourwedding, region data-source-cover/content/kind; binding data-ow-text/href/photo/gallery, data-ow-event-slot, data-ow-date dan data-ow-calendar. OurWeddingSource mendukung rd.N.date/time/title_schedule, schedule_address:tempat/jalan, address, schedule_location dan link_lokasi per acara. Teks editan builder, visibilitas RSVP/ucapan, status anchor, rekening/alamat hadiah sudah diperiksa melalui8 uji/49 assertion. Runtime JS/CSS tetap milik001. Metadata001 belum dipasang.

Kapasitas disk: C/D sempat0 byte; capture001 berhenti di penjaga15MB. Pemilik diminta mengosongkan minimal1GB pada kedua drive. Cache HTML sementara aqiqah001 milik sesi ini dikompresi lossless; tidak menyentuh scratch/berkas002 atau003. Capture dilanjutkan hanya jika ruang cukup.

Checkpoint akhir sementara: BLOCKED karena disk (D tersisa626688 byte pada pengecekan terakhir). Sumber lengkap2/20: Love Line606065566 dan Senja Seine901938047;95 aset cocok SHA256/ukuran. Seri1851601958 belum selesai dan tidak boleh dimasukkan katalog sebelum capture berhasil. Belum ada batch-001.json final, thumbnail20, atau impor DB Our-Wedding. Tidak ada browser/capture aktif. Reservasi20 tetap berlaku dan tidak bentrok002/003.

Verifikasi: OurWeddingSourceTemplateTest8/49 lolos; Pint berkas sesi ini lolos. Suite keseluruhan93 lolos/2 gagal/15893 assertions: dua kegagalan berasal dari OurWeddingBatchTwoTest yang menunggu metadata002 milik sesi lain. PHPUnit juga gagal menyimpan result cache karena disk penuh. Tidak mengubah berkas002.

Lanjut setelah pemilik mengosongkan ruang: node scripts/capture-ourwedding.cjs 0 20 --reuse-source, lalu refresh Love Line dengan13 1 --reuse-source --refresh. Sesudah20 dokumen siap, jalankan staging40 ukuran, thumbnail390-cover JPEG menjadiWebP dan final metadata, review, instalasi append dengan backup, serta verifikasi aplikasi/save rollback. Jangan jalankan installer sebelum seluruh tahap lolos.

Pembaruan ruang: D sempat tersedia58MB lagi; capture001 mencoba melanjutkan serial dengan TEMP/TMP pada D dan penjaga15MB. C tetap0. Status akhir2/20 di atas adalah checkpoint, bukan hitungan real-time. PNG screenshot aqiqah001 duplikat sudah dibuang; thumbnail publik dan laporan uji/backups tetap ada.

2026-12-04: kapasitas telah tersedia kembali dan capture001 dilanjutkan. Koreksi checkpoint lama: Seri Kesuma adalah733009151;1851601958 adalah Black&gold milik003 dan tidak disentuh sesi ini.12 desain001 tersimpan/lolos browser320/390/1440 (satu URL proksi Kliping sedang dinormalisasi). PHP12 tests/65 assertions; reviewer mengonfirmasi judul formulir editan, address-gift sentinel, QR/instructions dan status anchor bersih pada Senja/LoveLine. Masih menunggu8 sumber001 sebelum staging/impor.
