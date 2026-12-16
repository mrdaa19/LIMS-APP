# Rancangan Fitur Klinik — LIMS-APP

Dokumen ini merangkum rencana penambahan modul **Klinik** ke LIMS-APP. Rancangan
disusun berdasarkan dokumen `simalabes.docx` (kumpulan tangkapan layar alur
klinik) dan penalaran terhadap pola aplikasi yang sudah ada.

> Status: **tahap 1 (pondasi) sudah diimplementasikan** — skema data, API, dan UI
> dasar. Form cetak lanjutan dikerjakan bertahap.

## 1. Latar belakang & tujuan

LIMS saat ini menangani permintaan pengujian umum (KESMAS, dsb). Fitur Klinik
menambahkan alur permohonan uji yang berpusat pada **pasien** (bukan pelanggan/
instansi), dengan data wali pasien, tindakan medis khusus, diagnosa, dan hasil
pemeriksaan per pasien.

## 2. Ruang lingkup

**Dikerjakan pada tahap ini**
- Skema tabel klinik (MySQL + PostgreSQL).
- Data pasien klinik (termasuk wali pasien untuk anak/lansia).
- Master data klinik: dokter pengirim, tindakan medis khusus, lokasi sampel.
- Permohonan uji klinik + detail pemeriksaan (bisa dari katalog parameter atau manual).
- Pencatatan hasil pemeriksaan (draft & finalisasi).
- Ringkasan/statistik klinik di dashboard.
- Pratinjau & cetak formulir permohonan (via modal `printArea`).
- Cetak label sampel pasien (`klinikPrintLabel`).
- LHU resmi khusus klinik (`klinikPreviewLhu`, aktif saat permohonan berstatus Selesai).
- Kasir pembayaran klinik (`klinik-pembayaran`: daftar tagihan, pelunasan, tombol LHU).
- Penjadwalan pengambilan sampel (`klinik-jadwal`: ubah tanggal sampling via aksi `schedule`).
- Manajemen sampel lanjutan (`klinik-sampel`: tabel `klinik_sampel`, nomor `SPK-YYYYMM-####`, status pengambilan).
- Serah-terima pasien ke Permintaan Uji umum (`klinikSyncPelanggan`: prefill nama/No. RM/HP/alamat).
- Tarik data pelanggan umum ke pasien klinik (`klinikAmbilDariPelanggan` + `?type=pelanggan`, sumber tabel `permintaan`).

**Belum dikerjakan (bertahap)**
- Master pelanggan terpusat (saat ini pelanggan hanya tersimpan di header `permintaan`, sehingga sinkronisasi memakai agregasi `DISTINCT`).

## 3. Alur kerja

```mermaid
flowchart LR
  A[Registrasi Pasien] --> B[Input Permohonan Uji Klinik]
  B --> C[Pilih pemeriksaan / katalog]
  C --> D[Antrean Pemeriksaan]
  D --> E[Input Hasil]
  E --> F[Finalisasi]
  F --> G[Pratinjau & Cetak Formulir]
```

1. **Registrasi Pasien** — petugas mengisi identitas pasien; untuk anak/lansia
   wali pasien wajib diisikan (nama, hubungan, no. HP).
2. **Permohonan Uji** — pilih pasien, dokter pengirim, lokasi sampel, tindakan
   medis khusus, jenis & volume spesimen, diagnosa; tambahkan baris pemeriksaan.
3. **Antrean & Hasil** — laboran membuka antrean, mengisi hasil per pemeriksaan,
   menyimpan draft, lalu finalisasi.
4. **Cetak** — formulir permohonan dapat dipratinjau & dicetak dari menu detail.

## 4. Data & skema

| Tabel | Fungsi | Kolom kunci |
| --- | --- | --- |
| `klinik_pasien` | Identitas pasien + wali | `pasienNoRm` (unik, auto `RM-YYYYMM-####` bila kosong), `pasienNama`, umur T/B/H, `pasienWali*` |
| `klinik_dokter` | Master dokter pengirim | `dokterNama`, `dokterSpesialisasi`, `dokterNoHp` |
| `klinik_tindakan` | Master tindakan medis khusus | `tindakanNama`, `tindakanKeterangan` |
| `klinik_lokasi_sampel` | Master lokasi pengambilan | `lokasiNama`, `lokasiKeterangan` |
| `klinik_permintaan` | Header permohonan | `permintaanNoRegister` (unik, `KLN-YYYYMM-####`), `permintaanPasienId`, status, pembayaran |
| `klinik_permintaan_detail` | Baris pemeriksaan | `detailNamaPemeriksaan`, `detailHarga`, `detailHasil`, `detailHasilStatus` |

Status permohonan: `0 Draft`, `1 Diajukan`, `2 Diproses`, `3 Selesai`
(selaras dengan modul permintaan lama).

## 5. Perubahan kode

- `database/migrations/20261215_create_klinik.mysql.sql` & `.pgsql.sql`
- `api/migrate_klinik.php` — menjalankan migrasi & mendaftarkan modul `klinik`.
- `api/klinik.php` — endpoint CRUD pasien, master, permohonan, hasil.
- `dashboard.html` — view `klinik`, `klinik-pasien`, `klinik-permintaan-baru`,
  `klinik-master`, `klinik-hasil`, plus modal hasil klinik.
- `assets/js/app.js` — fungsi `loadKlinik*`, routing, submit form.

## 6. Hak akses

Modul baru `klinik` didaftarkan otomatis oleh `api/migrate_klinik.php`.
Akses diatur per pengguna lewat **Manajemen Pengguna & Hak Akses Modul**.
Operasi tulis (`POST/PUT/DELETE`) memerlukan modul `klinik`; migrasi butuh
modul `master-parameter`.

## 7. Langkah apply

1. Jalankan migrasi (lihat README bagian Klinik).
2. Login dengan akun ber-akses **Master Parameter**.
3. Berikan hak akses modul **Klinik** ke pengguna terkait.
