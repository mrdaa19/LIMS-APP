---
description: "Mulai sesi coding LIMS-APP hemat token: tetapkan ruang lingkup, batasi pembacaan file, diff terkecil, verifikasi proporsional."
name: "Sesi Hemat Token"
argument-hint: "Tujuan/ruang lingkup tugas, mis. 'perbaiki filter status di api/klinik.php'"
agent: "agent"
---

Jalankan sesi kerja LIMS-APP dengan disiplin hemat token berikut. Patuhi `.github/copilot-instructions.md`.

## Langkah
1. **Tetapkan ruang lingkup** dari deskripsi tugas: hasil yang diinginkan, file/area terkait, batasan ("jangan ubah X"), dan cara verifikasi. Bila tugas besar atau ambigu, ajukan rencana pecahan dulu dan tunggu konfirmasi sebelum coding.
2. **Eksplorasi minimal**: pakai `grep_search`/`file_search` dan telusuri simbol (`vscode_listCodeUsages`) alih-alih memuat seluruh repo. Baca potongan besar sekali jalan; hindari pembacaan kecil berurutan dan baca-ulang file.
3. **Rencana difft terkecil** yang memenuhi kriteria penerimaan; jangan memformat ulang kode yang tidak berkaitan.
4. **Terapkan** dengan `replace_string_in_file` (fallback: `insert_edit_into_file`). Kelompokkan edit per file.
5. **Verifikasi proporsional**: `php -l api/<file>.php` untuk PHP, `node --check assets/js/app.js` untuk JS. Jangan klaim lulus tanpa bukti.
6. **Laporkan ringkas**: file berubah (+1 baris alasan), perintah yang benar-benar dijalankan + hasil, risiko/ketidakpastian.

## Larangan
- Jangan menampilkan isi file/diff panjang ke chat; biarkan edit terpasang.
- Jangan mengirim secret, kredensial, atau data pasien/laboratorium nyata; gunakan data sintetis.
- Jangan memperluas ruang lingkup atau menyentuh modul lain tanpa persetujuan.
- Jangan mengarang hasil tes/deployment, skema DB, atau pipeline CI yang tidak terlihat di kode.

Ruang lingkup tugas: ${input:scope}
