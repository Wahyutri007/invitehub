# Template Catalog Polish Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox syntax for tracking.

**Goal:** Rapikan semua template aktif dan berikan6 gambar contoh berbeda yang cocok dengan tema masing-masing.
**Architecture:** Perluas lapisan presentasi yang sudah ada dengan pemilihan kelompok gambar; sumber/batch/DB tetap menjadi identitas asli. Perbaiki tata letak pada lapisan bersama berdasarkan bukti browser.
**Tech Stack:** Laravel12, PHP8.4, Blade, CSS/JS, Playwright, built-in imagegen, ffmpeg.
**Spec:** docs/superpowers/specs/2026-12-04-template-catalog-polish-design.md

## Global Constraints
- Seluruh katalog aktif; snapshot daftar terbaru pada audit akhir.
- Pakai ilustrasi3D original dan pertahankan ciri tiap tema.
- Unggahan pengguna diprioritaskan; jangan mengubah data undangan/manifest batch lain.
- Periksa320x568,390x844,768x1024,1440x900.

## Review Focus
- Template keluarga jangan memakai adegan pasangan pengantin.
- Teks panjang, galeri kosong/satu foto, dan layar pendek tetap bisa digunakan.
- Gambar pelanggan tidak tertimpa gambar contoh.
- Latar ornamen/logo/QR tidak dianggap foto galeri.
- Native source actions/galeri/musik tetap bekerja dengan keyboard dan reduced-motion.

## Task1: Selesaikan batch001
- [x]20 sumber +774 URL asset audit.
- [x]40 staging previews,20 thumbnail,15 tes236 asersi.
- [x]Impor append20;212 baris sebelumnya dan data undangan tetap; apply/edit/save20 rollback.
- [x]40 preview terpasang lolos.
- [ ]Perbarui catatan batch setelah polish final.

## Task2: Adegan tematik
- [ ]Generate8 lembar6 adegan dengan karakter original sebagai referensi, simpan prompt/provenance dan WebP.
- [ ]Tes pemilihan tema/jenis acara,6gambarunik,prioritasunggahan RED.
- [ ]Tambah config resolver kecil dan perluas InvitationIllustrations; teruskan konteks tema melalui InvitationSections/view.
- [ ]Jalankan tes sampai GREEN dan periksa kontak visual tiapkelompok.

## Task3: Audit dan perapian
- [ ]Inventaris template aktif; screenshot/kondisi empat ukuran; temukan cacat sebelum fix.
- [ ]Perbaiki geometri/teks/gambar/controls pada lapisan tersempit; source overlay BoardingPass perlu tindakan lokal.
- [ ]Regresi browser untuk cacat yang ditemukan dan seluruh katalog; regenerasi thumbnail.

## Task4: Verifikasi akhir
- [ ]Tes fitur relevan dan suite penuh; catat kegagalan milik pekerjaan lain secara tepat.
- [ ]Pint berkas milik tugas, syntax JS, Impeccable detector sekali.
- [ ]Periksa visual terpilih, sumber/aset/userdata tetap, perbarui laporan dan manifest status.
