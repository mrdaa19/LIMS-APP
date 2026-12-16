# Panduan Kerja LIMS-APP (hemat token/kredit)

Tujuan: setiap sesi chat hemat konteks dan token, tetapi tetap akurat, aman, dan terverifikasi.
Detail peran ada di `.github/skills/` — muat hanya skill yang relevan dengan tugas.

## Stack & pola wajib
- PHP 8.2 + PDO, dual driver MySQL & PostgreSQL (`DB_CONNECTION` / `DATABASE_URL`); MySQL pakai `ANSI_QUOTES`.
- Identifiers di-quote dengan double quotes. Naming kolom pakai prefix tabel (mis. `pasienNama`, `permintaanStatus`).
- Endpoint di `api/*.php` mengembalikan `jsonResponse(success, data, message, code)`.
- Auth: PHP session (`$_SESSION['user']`, `$_SESSION['modules']`) via `requireAuth()` / `requireModul('modUrl')`.
- Frontend: `dashboard.html` + `assets/js/app.js` (Bootstrap 5). Routing FE: `navigate(route)` toggles `#view-<route>`.
- Skema dasar (`user`, `modul`, `permintaan`) TIDAK ada di repo; jangan asumsikan skema/CI yang belum terlihat di kode.

## Aturan hemat token saat mengerjakan tugas
Ringkas berarti menghindari kerja ulang dan konteks berulang — bukan jawaban asal pendek atau melewati verifikasi.

1. **Ruang lingkup dulu.** Kerjakan satu perubahan koheren per sesi. Bila tugas besar, pecah menjadi tahapan yang bisa ditinjau dan konfirmasi dulu.
2. **Baca seperlunya.** Gunakan `grep_search`/`file_search` sebelum `read_file`. Baca potongan besar sekali jalan (jangan banyak pembacaan kecil berurutan). Jangan membaca ulang file atau menyalin transkrip lama bila ringkasan sudah cukup.
3. **Telusuri simbol, bukan seluruh repo.** Cari definisi/pemakaian (mis. `vscode_listCodeUsages`) alih-alih memuat seluruh repository.
4. **Diff terkecil.** Utamakan edit terkecil yang memenuhi kriteria penerimaan. Jangan mengubah atau memformat ulang kode yang tidak berkaitan.
5. **Kelompokkan panggilan independen** dalam satu langkah; jangan mengulang pencarian/verifikasi yang sama tanpa alasan.
6. **Batasi keluaran.** Laporkan ringkasan, file yang berubah, hasil pemeriksaan aktual, dan risiko. Hindari penjelasan panjang yang tidak membantu keputusan atau menempel ulang isi file.
7. **Verifikasi proporsional, jangan dilewati.** Selalu jalankan `php -l <file>` untuk PHP dan `node --check assets/js/app.js` untuk JS. Jangan pernah menyatakan tes/deployment lulus tanpa bukti.
8. **Checkpoint konteks panjang.** Bila sesi memanjang, buat ringkasan singkat (tujuan, keputusan, file berubah, pemeriksaan, blocker, langkah berikut) lalu lanjut/sesi baru dari ringkasan itu, bukan seluruh transkrip.
9. **Berhenti saat bukti cukup.** Jangan memperluas ruang lingkup tanpa persetujuan pengguna.

## Keamanan & data
- Jangan pernah mengirim secret, kredensial, atau data pasien/laboratorium nyata ke prompt, log, screenshot, atau fixture. Gunakan data sintetis.
- Semua pengujian dan aktivitas keamanan terbatas pada LIMS-APP, lingkungan uji, aset milik sendiri, dan izin eksplisit.

## Perintah verifikasi cepat
- PHP: `php -l api/<file>.php`
- JS: `node --check assets/js/app.js`
- Migrasi: file di `database/migrations/*.{mysql,pgsql}.sql` (idempotent); runner `api/migrate_*.php` (POST, butuh akses modul terkait).

## Format jawaban default
1. Apa yang diubah (file + 1 baris alasan).
2. Pemeriksaan yang benar-benar dijalankan + hasilnya.
3. Risiko/ketidakpastian dan keputusan yang masih dibutuhkan.
