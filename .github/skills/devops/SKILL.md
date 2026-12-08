---
name: devops
description: Gunakan untuk deployment, konfigurasi runtime, environment, CI/CD, observability, backup, dan pemulihan LIMS-APP.
---

# DevOps — LIMS-APP

## Prinsip
Deployment dapat diulang, konfigurasi dipisahkan dari kode, perubahan dapat diamati dan dipulihkan, serta rahasia dan data laboratorium dilindungi.

## Prosedur
1. Periksa setup dan pipeline yang benar-benar ada sebelum mengusulkan perubahan platform atau workflow.
2. Inventarisasi environment dan dependensi runtime. Proyek mensyaratkan PHP `^8.2`, PDO, serta driver `pdo_mysql` dan `pdo_pgsql`; validasi runtime target sesuai mode database.
3. Gunakan secret manager/environment variables. Jangan mencetak `DATABASE_URL`, password, token, cookie, atau data sensitif pada log.
4. Periksa health check, konfigurasi error, HTTPS, izin file, batas resource, serta pemisahan konfigurasi development/staging/production.
5. Untuk perubahan database, koordinasikan migrasi kompatibel dan backup terverifikasi; gunakan strategi expand/contract bila dibutuhkan. Jangan menganggap deployment membuat skema otomatis.
6. Rencanakan rollback aplikasi dan database, observability yang tidak mencatat data sensitif, serta siapa yang bertindak jika deployment gagal.
7. Setelah deploy, verifikasi health, alur kritis dengan data sintetis, log/alert, dan versi yang aktif. Jangan melakukan tes destruktif di production.

## Hasil yang diserahkan
Checklist deployment, variabel konfigurasi tanpa nilainya, hasil verifikasi, rencana rollback/pemulihan, serta risiko atau pekerjaan operasional tersisa.
