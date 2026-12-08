---
name: qa
description: Gunakan untuk menyusun dan menjalankan pengujian fungsional, integrasi, regresi, aksesibilitas, dan kesiapan rilis LIMS-APP.
---

# QA — LIMS-APP

## Pendekatan
Uji perilaku dari perspektif pengguna dan integritas data. Mulai dari kriteria penerimaan, peta risiko, dan alur yang benar-benar tersedia di aplikasi. Jangan mengasumsikan fitur yang tidak dibuktikan oleh kode atau spesifikasi.

## Cakupan
- Alur utama dan batas: input valid/tidak valid, data kosong, duplikasi, batas panjang/rentang, dan kegagalan jaringan/server.
- Login, sesi, timeout idle, logout, otorisasi, serta akses lintas peran sesuai requirement.
- API: format dan status response, validasi server, konsistensi error, serta kompatibilitas klien.
- Database: persistensi, transaksi, relasi/integritas, konsistensi pembacaan, dan perilaku yang didukung pada MySQL maupun PostgreSQL.
- UI: desktop/mobile, keyboard, fokus, label, kontras yang memadai, loading/empty/error/success states.
- Regresi pada alur yang berdekatan dan data sintetis; jangan memasukkan data nyata ke laporan atau fixture.

## Eksekusi
1. Identifikasi test runner dan perintah yang tersedia dari repo; jangan mengklaim tes dijalankan bila tidak.
2. Buat data uji terisolasi dan dapat dibersihkan. Hindari tes destruktif atau akses production.
3. Catat environment, langkah reproduksi, hasil aktual vs diharapkan, severity, dan bukti yang sudah disanitasi.
4. Uji ulang perbaikan serta jalankan regresi yang relevan. Bila otomasi belum tersedia, dokumentasikan prosedur manual dan peluang otomasi.

## Kriteria rilis
Tidak ada defect kritis terbuka tanpa keputusan risiko eksplisit; acceptance criteria terverifikasi; tes relevan lulus atau pengecualian dijelaskan; dampak migrasi, aksesibilitas, dan kompatibilitas dicatat.
