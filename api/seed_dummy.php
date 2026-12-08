<?php
require_once __DIR__ . '/config/database.php';

if (($_GET['key'] ?? '') !== 'initlims2026') {
    jsonResponse(false, null, 'Akses ditolak', 403);
}

$sql = <<<'SQL'
TRUNCATE TABLE
  "hasil_pemeriksaan",
  "permintaan_detail",
  "permintaan_sampel",
  "permintaan",
  "parameter_uji",
  "kategori_parameter",
  "paket",
  "user_modul",
  "modul",
  "user",
  "user_level"
RESTART IDENTITY CASCADE;

INSERT INTO "user_level" ("userLevelId", "userLevelTitle") VALUES
(1, 'Administrator'),
(2, 'Analis Laboratorium'),
(3, 'Petugas Loket & Kasir');

INSERT INTO "modul" ("modId", "modTitle", "modUrl", "modStatus") VALUES
(1, 'Dashboard', 'dashboard', 1),
(2, 'Master Paket & Parameter', 'master-parameter', 1),
(3, 'Permintaan Uji', 'permintaan-baru', 1),
(4, 'Input Hasil Lab', 'antrean-pengujian', 1),
(5, 'Pembayaran & LHU', 'pembayaran-lhu', 1),
(6, 'Manajemen User', 'manajemen-user', 1);

INSERT INTO "paket" ("paketId", "paketNama", "paketIcon", "paketWarna", "paketStatus") VALUES
(1, 'Uji Kualitas Air Bersih', 'ti ti-droplet', 'primary', 1),
(2, 'Uji Air Limbah (IPAL)', 'ti ti-flask', 'success', 1),
(3, 'Uji Kualitas Udara Ambien', 'ti ti-wind', 'info', 1);

INSERT INTO "kategori_parameter" ("katParamId", "katParamPaketId", "katParamNama", "katParamUrutan", "katParamStatus") VALUES
(1, 1, 'Parameter Fisika', 1, 1),
(2, 1, 'Parameter Kimia', 2, 1),
(3, 1, 'Parameter Mikrobiologi', 3, 1),
(4, 2, 'Parameter Kimia Limbah', 1, 1),
(5, 3, 'Parameter Gas & Partikulat', 1, 1);

INSERT INTO "parameter_uji" ("paramId", "paramKatParamId", "paramNama", "paramSatuan", "paramBakuMutu", "paramMetode", "paramHarga", "paramUrutan", "paramStatus") VALUES
(1, 1, 'Suhu', '°C', 'Suhu udara ± 3', 'SNI 06-6989.23-2005', 25000.00, 1, 1),
(2, 1, 'Kekeruhan', 'NTU', 'Maks 25', 'SNI 06-6989.25-2005', 45000.00, 2, 1),
(3, 1, 'Zat Padat Terlarut (TDS)', 'mg/L', 'Maks 1000', 'SNI 6989.27:2019', 40000.00, 3, 1),
(4, 2, 'pH', '-', '6.5 - 8.5', 'SNI 6989.11:2019', 35000.00, 1, 1),
(5, 2, 'Besi (Fe)', 'mg/L', 'Maks 1.0', 'SNI 6989.4:2009', 75000.00, 2, 1),
(6, 2, 'Mangan (Mn)', 'mg/L', 'Maks 0.5', 'SNI 6989.5:2009', 75000.00, 3, 1),
(7, 3, 'Total Coliform', 'CFU/100mL', '0', 'APHA 9222 B', 110000.00, 1, 1),
(8, 4, 'BOD5', 'mg/L', 'Maks 30', 'SNI 6989.72:2009', 120000.00, 1, 1),
(9, 4, 'COD', 'mg/L', 'Maks 100', 'SNI 6989.2:2019', 135000.00, 2, 1),
(10, 4, 'TSS', 'mg/L', 'Maks 30', 'SNI 6989.3:2019', 55000.00, 3, 1),
(11, 5, 'Sulfur Dioksida (SO2)', 'µg/Nm³', 'Maks 150', 'SNI 7119.7-2017', 150000.00, 1, 1);

INSERT INTO "permintaan" (
  "permintaanId", "permintaanNomor", "permintaanTgl", "permintaanTglDiterima", "permintaanTglDiperiksa",
  "permintaanNamaPelanggan", "permintaanAlamat", "permintaanNoRm", "permintaanNoHp",
  "permintaanPetugasSamplingId", "permintaanPetugasPengujianId",
  "permintaanStatus", "permintaanPaymentStatus", "permintaanPaymentMethod", "permintaanBakuMutu"
) VALUES
(1, 'REQ-202612-0001', '2026-12-05 08:30:00', '2026-12-05 09:00:00', '2026-12-06 14:20:00',
 'PT Tirta Sejahtera Mandiri', 'Jl. Ahmad Yani No. 45, Kawasan Industri', 'PLG-001', '081234567801',
 3, 2, 3, 1, 'Transfer', 'Permenkes RI No. 2 Tahun 2023'),

(2, 'REQ-202612-0002', '2026-12-07 10:15:00', '2026-12-07 10:45:00', NULL,
 'RS Umum Bhakti Husada', 'Jl. Diponegoro No. 112', 'PLG-002', '081234567802',
 3, 2, 2, 1, 'QRIS', 'PermenLHK No. P.68 Tahun 2016'),

(3, 'REQ-202612-0003', '2026-12-08 09:00:00', NULL, NULL,
 'CV Karya Pangan Nusantara', 'Jl. Raya Pantura Km. 14', 'PLG-003', '081234567803',
 3, NULL, 1, 0, NULL, 'Permenkes RI No. 2 Tahun 2023'),

(4, 'REQ-202612-0004', '2026-12-06 11:00:00', '2026-12-06 11:30:00', '2026-12-07 16:00:00',
 'Hotel Grand Kartika', 'Jl. Sudirman No. 88', 'PLG-004', '081234567804',
 3, 2, 3, 0, NULL, 'Permenkes RI No. 2 Tahun 2023');

INSERT INTO "permintaan_sampel" (
  "sampelId", "permintaanId", "sampelNomor", "sampelLokasi", "sampelJenis",
  "sampelWadah", "sampelVolume", "sampelTglDiterima", "sampelPetugasSamplingId", "sampelUrutan"
) VALUES
(1, 1, 'SMP-202612-0001', 'Sumur Bor Utama #1', 'Air Bersih', 'Botol Polietilen', '1000 mL', '2026-12-05 09:00:00', 3, 1),
(2, 1, 'SMP-202612-0002', 'Reservoir Distribusi', 'Air Bersih', 'Botol Kaca Steril', '500 mL', '2026-12-05 09:00:00', 3, 2),
(3, 2, 'SMP-202612-0003', 'Outlet IPAL Komunal', 'Air Limbah', 'Jerigen HDPE', '2000 mL', '2026-12-07 10:45:00', 3, 1),
(4, 3, 'SMP-202612-0004', 'Bak Penampungan Produksi', 'Air Bersih', 'Botol Polietilen', '1000 mL', '2026-12-08 09:00:00', 3, 1),
(5, 4, 'SMP-202612-0005', 'Kolam Renang Utama', 'Air Kolam', 'Botol Kaca', '500 mL', '2026-12-06 11:30:00', 3, 1);

INSERT INTO "permintaan_detail" ("detailId", "permintaanId", "sampelId", "paramId", "detailSatuan", "detailBakuMutu", "detailHarga") VALUES
(1, 1, 1, 1, '°C', 'Suhu udara ± 3', 25000.00),
(2, 1, 1, 2, 'NTU', 'Maks 25', 45000.00),
(3, 1, 1, 4, '-', '6.5 - 8.5', 35000.00),
(4, 1, 2, 5, 'mg/L', 'Maks 1.0', 75000.00),
(5, 1, 2, 7, 'CFU/100mL', '0', 110000.00),

(6, 2, 3, 4, '-', '6.0 - 9.0', 35000.00),
(7, 2, 3, 8, 'mg/L', 'Maks 30', 120000.00),
(8, 2, 3, 9, 'mg/L', 'Maks 100', 135000.00),
(9, 2, 3, 10, 'mg/L', 'Maks 30', 55000.00),

(10, 3, 4, 2, 'NTU', 'Maks 25', 45000.00),
(11, 3, 4, 3, 'mg/L', 'Maks 1000', 40000.00),
(12, 3, 4, 4, '-', '6.5 - 8.5', 35000.00),

(13, 4, 5, 2, 'NTU', 'Maks 0.5', 45000.00),
(14, 4, 5, 4, '-', '7.0 - 7.8', 35000.00),
(15, 4, 5, 7, 'CFU/100mL', '0', 110000.00);

INSERT INTO "hasil_pemeriksaan" ("hasilId", "permintaanDetailId", "hasilNilai", "hasilMetode", "hasilWaktu", "hasilPemeriksa", "hasilStatus") VALUES
(1, 1, '27.4', 'SNI 06-6989.23-2005', '2026-12-06 10:15:00', 'Rina Wijaya, S.Si', 1),
(2, 2, '1.82', 'SNI 06-6989.25-2005', '2026-12-06 10:30:00', 'Rina Wijaya, S.Si', 1),
(3, 3, '7.24', 'SNI 6989.11:2019', '2026-12-06 11:00:00', 'Rina Wijaya, S.Si', 1),
(4, 4, '0.12', 'SNI 6989.4:2009', '2026-12-06 13:10:00', 'Rina Wijaya, S.Si', 1),
(5, 5, '0', 'APHA 9222 B', '2026-12-06 14:15:00', 'Rina Wijaya, S.Si', 1),

(6, 6, '7.65', 'SNI 6989.11:2019', '2026-12-07 14:00:00', 'Rina Wijaya, S.Si', 0),
(7, 7, '18.4', 'SNI 6989.72:2009', '2026-12-07 15:20:00', 'Rina Wijaya, S.Si', 0),

(8, 13, '0.35', 'SNI 06-6989.25-2005', '2026-12-07 13:40:00', 'Rina Wijaya, S.Si', 1),
(9, 14, '7.40', 'SNI 6989.11:2019', '2026-12-07 14:10:00', 'Rina Wijaya, S.Si', 1),
(10, 15, '0', 'APHA 9222 B', '2026-12-07 15:50:00', 'Rina Wijaya, S.Si', 1);
SQL;

try {
    $pdo->beginTransaction();
    $pdo->exec($sql);

    $hash = password_hash('admin123', PASSWORD_BCRYPT);
    $insUser = $pdo->prepare('
        INSERT INTO "user" ("userId", "userName", "userNip", "userJabatan", "userUsername", "userPassword", "userLevId", "userStatus", "userSavedUserId")
        VALUES (?, ?, ?, ?, ?, ?, ?, 1, 1)
    ');
    $insUser->execute([1, 'Administrator LIMS', '199001012020011001', 'Kepala Laboratorium', 'admin', $hash, 1]);
    $insUser->execute([2, 'Rina Wijaya, S.Si', '199405122021022003', 'Analis Kimia & Mikro', 'analis', $hash, 2]);
    $insUser->execute([3, 'Budi Santoso, A.Md', '199608202022031002', 'Petugas Loket & Sampling', 'kasir', $hash, 3]);

    $pdo->exec('
        INSERT INTO "user_modul" ("usmoUserId", "usmoModId") VALUES
        (1,1),(1,2),(1,3),(1,4),(1,5),(1,6),
        (2,1),(2,4),
        (3,1),(3,3),(3,5)
    ');

    foreach ([
        ['user_level', 'userLevelId'],
        ['user', 'userId'],
        ['modul', 'modId'],
        ['user_modul', 'usmoId'],
        ['paket', 'paketId'],
        ['kategori_parameter', 'katParamId'],
        ['parameter_uji', 'paramId'],
        ['permintaan', 'permintaanId'],
        ['permintaan_sampel', 'sampelId'],
        ['permintaan_detail', 'detailId'],
        ['hasil_pemeriksaan', 'hasilId']
    ] as [$tbl, $col]) {
        $pdo->exec("SELECT setval(pg_get_serial_sequence('\"$tbl\"', '$col'), COALESCE(MAX(\"$col\"), 1)) FROM \"$tbl\"");
    }

    $pdo->commit();
    jsonResponse(true, null, 'Data dummy LIMS berhasil diisi (3 user, 3 paket, 11 parameter, 4 order uji)');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    jsonResponse(false, null, 'Gagal isi data dummy: ' . $e->getMessage(), 500);
}
