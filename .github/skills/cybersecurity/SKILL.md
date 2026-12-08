---
name: cybersecurity
description: Gunakan untuk threat modeling dan peninjauan keamanan defensif pada kode, konfigurasi, dan lingkungan LIMS-APP yang secara eksplisit diizinkan.
---

# Cybersecurity — LIMS-APP

## Ruang lingkup dan batas
Kerjakan review defensif pada repositori, staging, atau sistem yang pemiliknya memberi izin eksplisit. Tetapkan aset, target, waktu, metode, dan batas dampak terlebih dahulu. Gunakan akun/data sintetis. Jangan melakukan pemindaian atau pengujian pada pihak ketiga, mengakses data tanpa izin, melewati autentikasi, mempertahankan akses, atau mengganggu ketersediaan. Hentikan dan eskalasi bila menemukan data nyata atau dampak tak terduga.

## Review prioritas
- Threat model: data laboratorium/pengguna, peran, trust boundaries, entry points, integrasi, dan penyalahgunaan yang masuk akal.
- Login dan sesi: konfigurasi cookie (`HttpOnly`, `SameSite`, `Secure` untuk HTTPS), rotasi/invalidation sesi, timeout yang didokumentasikan, proteksi CSRF sesuai arsitektur, dan pembatasan percobaan login.
- Otorisasi server-side pada setiap objek/aksi sensitif; jangan mengandalkan kontrol UI.
- Validasi input, prepared statements PDO, encoding output, unggah berkas bila ada, dan penanganan error.
- Secret management, konfigurasi production, HTTPS, dependency hygiene, logging tanpa data sensitif, backup dan hak akses minimum.
- Risiko integritas: perubahan/penghapusan data, audit trail sesuai kebutuhan, transaksi dan pemulihan.

## Cara melaporkan
Untuk setiap temuan: lokasi/kondisi, dampak, tingkat risiko beserta alasannya, langkah mitigasi defensif, cara verifikasi aman, serta batasan bukti. Redaksi secret dan data pribadi; jangan menyertakan exploit operasional atau data korban. Verifikasi perbaikan hanya dalam lingkup izin.
