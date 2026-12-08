# Skill untuk tim pengembangan LIMS-APP

Kumpulan skill ini membantu manusia maupun coding agent bekerja konsisten pada LIMS-APP. Pilih skill sesuai tugas, lalu kombinasikan bila pekerjaan lintas fungsi.

## Skill yang tersedia

- `project-manager`: perencanaan, prioritas, acceptance criteria, koordinasi, dan rilis.
- `fullstack-developer`: perubahan aplikasi PHP 8.2, API, HTML, dan JavaScript.
- `devops`: konfigurasi runtime, environment, deployment, observability, dan pemulihan.
- `qa`: strategi pengujian fungsional, integrasi, regresi, aksesibilitas, dan rilis.
- `cybersecurity`: tinjauan keamanan defensif dan pengujian berizin.
- `database-engineer`: desain skema, kompatibilitas PostgreSQL/MySQL, migrasi, integritas, dan backup.
- `product-writer-designer`: UI, UX, microcopy, dan penulisan yang spesifik serta alami.
- `authorized-web-reverse-engineering`: analisis aplikasi milik sendiri atau yang memiliki izin eksplisit.
- `token-efficient-ai`: menghemat token harian dan menjaga sesi AI tetap terarah tanpa mengorbankan kualitas, keamanan, atau verifikasi.

## Alur kerja bersama

1. Pahami tujuan pengguna, alur terkait, batasan data, dan perilaku yang sudah ada sebelum mengubah kode.
2. Tulis rencana singkat, kriteria penerimaan yang bisa diuji, risiko, serta dampak pada API dan database.
3. Implementasikan perubahan sekecil mungkin; ikuti pola dan bahasa yang sudah digunakan di repositori.
4. Jalankan pemeriksaan yang tersedia. Jangan menyatakan tes/deployment berhasil bila belum dijalankan.
5. Minta tinjauan QA dan keamanan sesuai risiko. Untuk perubahan skema, sertakan rencana migrasi dan pemulihan.
6. Perbarui dokumentasi konfigurasi atau operasional bila perilaku berubah. Tutup pekerjaan dengan ringkasan, bukti verifikasi, dan risiko yang tersisa.

## Konteks repositori

- Backend menggunakan PHP `^8.2` dan PDO; `composer.json` mendeklarasikan driver MySQL dan PostgreSQL.
- README menjelaskan `DB_CONNECTION`/`DATABASE_URL`, konfigurasi environment, kompatibilitas nama tabel/kolom, dan sesi PHP dengan cookie `HttpOnly`, `SameSite=Lax`, serta timeout idle 60 menit.
- Mengganti koneksi database tidak otomatis membuat skema atau memigrasikan data. Jangan mengasumsikan skema, framework, test runner, maupun pipeline CI yang belum ditemukan di kode.
- Jangan menaruh kredensial, data pasien/laboratorium, atau data sensitif dalam commit, log, screenshot, prompt, maupun fixture tanpa anonimisasi.

## Batas keselamatan

Semua aktivitas keamanan dan reverse engineering harus terbatas pada LIMS-APP, lingkungan uji, data sintetis, dan aset yang pemiliknya memberi izin eksplisit. Dilarang mengakses akun/data orang lain, menghindari autentikasi, mengganggu layanan, atau memindai target pihak ketiga. Hentikan pengujian bila muncul data nyata atau dampak yang tidak direncanakan.
