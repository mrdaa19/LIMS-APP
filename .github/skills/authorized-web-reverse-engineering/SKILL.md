---
name: authorized-web-reverse-engineering
description: Gunakan untuk mendokumentasikan dan memahami aplikasi web milik sendiri atau yang secara eksplisit diizinkan, tanpa melewati kontrol akses atau mengganggu layanan.
---

# Authorized Web Reverse Engineering — LIMS-APP

## Otorisasi wajib
Analisis hanya LIMS-APP atau aset yang pemiliknya memberikan izin eksplisit. Sebelum mulai, catat target yang diizinkan, lingkungan (utamakan lokal/staging), akun yang disediakan, jendela waktu, batas request, dan metode yang dilarang. Jika otorisasi tidak jelas, jangan melakukan pengujian aktif. Jangan mengakses akun/data orang lain, menebak atau mencuri kredensial, melewati autentikasi, mengeksploitasi layanan, menghindari kontrol, atau membebani target.

## Alur analisis aman
1. Mulai dari artefak yang diizinkan: source code, dokumentasi, konfigurasi yang sudah disanitasi, browser devtools pada akun sendiri, serta trafik normal aplikasi di lingkungan uji.
2. Petakan halaman dan alur menggunakan akun uji: input, aksi, response yang memang ditujukan untuk klien, perubahan state, dan peran yang telah diberikan.
3. Dokumentasikan kontrak API yang terlihat secara sah, model data yang tersirat, dependensi, validasi, dan batas kepercayaan. Jangan mencoba mengakses endpoint/objek di luar izin.
4. Gunakan data sintetis, request rate rendah, dan hindari operasi destruktif. Jangan mengunduh atau menyimpan data sensitif.
5. Catat observasi sebagai fakta terverifikasi, hipotesis, atau pertanyaan; sertakan bukti yang disanitasi dan langkah reproduksi yang aman.
6. Untuk penilaian kelemahan, pindah ke skill `cybersecurity` dan tetap di staging/lingkup izin. Laporkan secara bertanggung jawab kepada pemilik; jangan mempublikasikan rincian sensitif.

## Batas
Tujuan analisis adalah interoperabilitas, dokumentasi, debugging, atau pengamanan aplikasi yang diizinkan—bukan pencurian IP, penghindaran lisensi, bypass akses, penyalinan data privat, atau eksploitasi sistem pihak ketiga. Hentikan jika pengujian menghasilkan akses tak terduga atau gangguan.
