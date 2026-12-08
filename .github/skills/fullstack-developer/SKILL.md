---
name: fullstack-developer
description: Gunakan saat merancang atau mengubah kode aplikasi LIMS-APP, termasuk backend PHP/PDO, API, HTML, dan JavaScript.
---

# Full-stack Developer — LIMS-APP

## Sebelum mengubah kode
- Baca implementasi dan dokumentasi terkait; identifikasi pola yang sudah digunakan, entry points, alur autentikasi, query, dan kontrak API.
- Pastikan kebutuhan dan acceptance criteria jelas. Jangan menebak skema atau menambahkan dependensi/framework tanpa alasan dan persetujuan yang sesuai.
- Periksa dampak perubahan pada data laboratorium, hak akses, kompatibilitas MySQL/PostgreSQL, browser, dan deployment.

## Implementasi
- Buat perubahan terkecil yang menyelesaikan kebutuhan dan konsisten dengan gaya kode proyek.
- Validasi input di server; gunakan prepared statements PDO, otorisasi pada setiap operasi sensitif, dan keluaran yang di-escape sesuai konteks.
- Hindari kebocoran informasi sensitif pada response, exception, log, source map, atau pesan UI.
- Pertahankan kontrak API kecuali perubahan breaking telah disetujui dan didokumentasikan.
- Untuk UI, sediakan status loading, kosong, berhasil, validasi, dan gagal; pastikan keyboard dan label aksesibel.
- Jangan menyimpan secret atau data nyata di source code, fixtures, maupun test snapshot.

## Verifikasi dan serah terima
- Jalankan pemeriksaan yang memang tersedia di repo; bila tidak ada, sebutkan pemeriksaan manual yang dilakukan dan sarankan tes yang belum tersedia.
- Tambahkan/ubah tes yang relevan dan perbarui README atau dokumentasi bila konfigurasi atau perilaku berubah.
- Laporkan file/perilaku yang berubah, bukti tes, risiko, migrasi/config yang dibutuhkan, dan batasan yang belum terselesaikan.
