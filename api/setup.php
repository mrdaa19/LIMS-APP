<?php
require_once __DIR__ . '/config/database.php';

if (($_GET['key'] ?? '') !== 'initlims2026') {
    jsonResponse(false, null, 'Akses ditolak', 403);
}

$queries = [
    'DROP TABLE IF EXISTS "hasil_pemeriksaan" CASCADE',
    'DROP TABLE IF EXISTS "permintaan_detail" CASCADE',
    'DROP TABLE IF EXISTS "permintaan_sampel" CASCADE',
    'DROP TABLE IF EXISTS "permintaan" CASCADE',
    'DROP TABLE IF EXISTS "parameter_uji" CASCADE',
    'DROP TABLE IF EXISTS "kategori_parameter" CASCADE',
    'DROP TABLE IF EXISTS "paket" CASCADE',
    'DROP TABLE IF EXISTS "user_modul" CASCADE',
    'DROP TABLE IF EXISTS "modul" CASCADE',
    'DROP TABLE IF EXISTS "user" CASCADE',
    'DROP TABLE IF EXISTS "user_level" CASCADE',

    'CREATE TABLE "user_level" (
      "userLevelId" SERIAL PRIMARY KEY,
      "userLevelTitle" VARCHAR(100) NOT NULL
    )',

    'CREATE TABLE "user" (
      "userId" SERIAL PRIMARY KEY,
      "userName" VARCHAR(100) NOT NULL,
      "userNip" VARCHAR(30) DEFAULT NULL,
      "userJabatan" VARCHAR(100) DEFAULT NULL,
      "userUsername" VARCHAR(100) NOT NULL UNIQUE,
      "userPassword" VARCHAR(255) NOT NULL,
      "userLevId" INT DEFAULT 1 REFERENCES "user_level"("userLevelId") ON DELETE RESTRICT,
      "userStatus" INT DEFAULT 1,
      "userSavedUserId" INT DEFAULT NULL
    )',

    'CREATE TABLE "modul" (
      "modId" SERIAL PRIMARY KEY,
      "modTitle" VARCHAR(100) NOT NULL,
      "modUrl" VARCHAR(100) NOT NULL,
      "modStatus" INT DEFAULT 1
    )',

    'CREATE TABLE "user_modul" (
      "usmoId" SERIAL PRIMARY KEY,
      "usmoUserId" INT NOT NULL REFERENCES "user"("userId") ON DELETE CASCADE,
      "usmoModId" INT NOT NULL REFERENCES "modul"("modId") ON DELETE CASCADE,
      UNIQUE ("usmoUserId", "usmoModId")
    )',

    'CREATE TABLE "paket" (
      "paketId" SERIAL PRIMARY KEY,
      "paketNama" VARCHAR(255) NOT NULL,
      "paketIcon" VARCHAR(100) DEFAULT \'ti ti-flask\',
      "paketWarna" VARCHAR(50) DEFAULT \'primary\',
      "paketStatus" INT DEFAULT 1
    )',

    'CREATE TABLE "kategori_parameter" (
      "katParamId" SERIAL PRIMARY KEY,
      "katParamPaketId" INT NOT NULL REFERENCES "paket"("paketId") ON DELETE CASCADE,
      "katParamNama" VARCHAR(255) NOT NULL,
      "katParamUrutan" INT DEFAULT 0,
      "katParamStatus" INT DEFAULT 1
    )',

    'CREATE TABLE "parameter_uji" (
      "paramId" SERIAL PRIMARY KEY,
      "paramKatParamId" INT NOT NULL REFERENCES "kategori_parameter"("katParamId") ON DELETE CASCADE,
      "paramNama" VARCHAR(255) NOT NULL,
      "paramSatuan" VARCHAR(100) DEFAULT NULL,
      "paramBakuMutu" VARCHAR(255) DEFAULT NULL,
      "paramMetode" VARCHAR(255) DEFAULT NULL,
      "paramHarga" DECIMAL(10,2) DEFAULT 0.00,
      "paramUrutan" INT DEFAULT 0,
      "paramStatus" INT DEFAULT 1
    )',

    'CREATE TABLE "permintaan" (
      "permintaanId" SERIAL PRIMARY KEY,
      "permintaanNomor" VARCHAR(50) UNIQUE DEFAULT NULL,
      "permintaanTgl" TIMESTAMP DEFAULT NULL,
      "permintaanTglDiterima" TIMESTAMP DEFAULT NULL,
      "permintaanTglDiperiksa" TIMESTAMP DEFAULT NULL,
      "permintaanNamaPelanggan" VARCHAR(255) DEFAULT NULL,
      "permintaanAlamat" TEXT DEFAULT NULL,
      "permintaanNoRm" VARCHAR(50) DEFAULT NULL,
      "permintaanNoHp" VARCHAR(20) DEFAULT NULL,
      "permintaanLokasiSampel" VARCHAR(255) DEFAULT NULL,
      "permintaanWaktuSampel" TIMESTAMP DEFAULT NULL,
      "permintaanPetugasSampling" VARCHAR(100) DEFAULT NULL,
      "permintaanPetugasSamplingId" INT DEFAULT NULL,
      "permintaanPetugasPengujianId" INT DEFAULT NULL,
      "permintaanJenisSampel" VARCHAR(100) DEFAULT NULL,
      "permintaanWadah" VARCHAR(100) DEFAULT NULL,
      "permintaanVolume" VARCHAR(50) DEFAULT NULL,
      "permintaanStatus" INT DEFAULT 0,
      "permintaanPaymentStatus" INT DEFAULT 0,
      "permintaanCreatedAt" TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      "permintaanPaymentMethod" VARCHAR(50) DEFAULT NULL,
      "permintaanBakuMutu" TEXT DEFAULT NULL
    )',

    'CREATE TABLE "permintaan_sampel" (
      "sampelId" SERIAL PRIMARY KEY,
      "permintaanId" INT NOT NULL REFERENCES "permintaan"("permintaanId") ON DELETE CASCADE,
      "sampelNomor" VARCHAR(50) UNIQUE DEFAULT NULL,
      "sampelLokasi" VARCHAR(255) DEFAULT NULL,
      "sampelJenis" VARCHAR(100) DEFAULT NULL,
      "sampelWadah" VARCHAR(100) DEFAULT NULL,
      "sampelVolume" VARCHAR(50) DEFAULT NULL,
      "sampelTglDiterima" TIMESTAMP DEFAULT NULL,
      "sampelPetugasSamplingId" INT DEFAULT NULL,
      "sampelUrutan" INT DEFAULT 0
    )',

    'CREATE TABLE "permintaan_detail" (
      "detailId" SERIAL PRIMARY KEY,
      "permintaanId" INT NOT NULL REFERENCES "permintaan"("permintaanId") ON DELETE CASCADE,
      "sampelId" INT DEFAULT NULL REFERENCES "permintaan_sampel"("sampelId") ON DELETE CASCADE,
      "paramId" INT NOT NULL REFERENCES "parameter_uji"("paramId") ON DELETE RESTRICT,
      "detailSatuan" VARCHAR(100) DEFAULT NULL,
      "detailBakuMutu" VARCHAR(255) DEFAULT NULL,
      "detailHarga" DECIMAL(10,2) DEFAULT 0.00
    )',

    'CREATE TABLE "hasil_pemeriksaan" (
      "hasilId" SERIAL PRIMARY KEY,
      "permintaanDetailId" INT NOT NULL UNIQUE REFERENCES "permintaan_detail"("detailId") ON DELETE CASCADE,
      "hasilNilai" VARCHAR(255) DEFAULT NULL,
      "hasilMetode" VARCHAR(100) DEFAULT NULL,
      "hasilWaktu" TIMESTAMP DEFAULT NULL,
      "hasilPemeriksa" VARCHAR(100) DEFAULT NULL,
      "hasilStatus" INT DEFAULT 0
    )',

    'INSERT INTO "user_level" ("userLevelId", "userLevelTitle") VALUES (1, \'Administrator\'), (2, \'Analis Laboratorium\'), (3, \'Petugas Loket & Kasir\')',
    'INSERT INTO "user" ("userId", "userName", "userNip", "userJabatan", "userUsername", "userPassword", "userLevId", "userStatus") VALUES (1, \'Administrator LIMS\', \'199001012020011001\', \'Kepala Lab\', \'admin\', \'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi\', 1, 1)',
    'INSERT INTO "modul" ("modId", "modTitle", "modUrl", "modStatus") VALUES (1, \'Dashboard\', \'dashboard\', 1), (2, \'Master Paket & Parameter\', \'master-parameter\', 1), (3, \'Permintaan Uji\', \'permintaan-baru\', 1), (4, \'Input Hasil Lab\', \'antrean-pengujian\', 1), (5, \'Pembayaran & LHU\', \'pembayaran-lhu\', 1), (6, \'Manajemen User\', \'manajemen-user\', 1)',
    'INSERT INTO "user_modul" ("usmoUserId", "usmoModId") VALUES (1,1),(1,2),(1,3),(1,4),(1,5),(1,6)',
    'INSERT INTO "paket" ("paketId", "paketNama", "paketIcon", "paketWarna", "paketStatus") VALUES (1, \'Uji Kualitas Air Bersih\', \'ti ti-droplet\', \'primary\', 1), (2, \'Uji Air Limbah (IPAL)\', \'ti ti-flask\', \'success\', 1)',
    'INSERT INTO "kategori_parameter" ("katParamId", "katParamPaketId", "katParamNama", "katParamUrutan") VALUES (1, 1, \'Parameter Fisika\', 1), (2, 1, \'Parameter Kimia\', 2)',
    'INSERT INTO "parameter_uji" ("paramId", "paramKatParamId", "paramNama", "paramSatuan", "paramBakuMutu", "paramMetode", "paramHarga", "paramUrutan") VALUES (1, 1, \'Suhu\', \'°C\', \'Suhu udara ± 3\', \'SNI 06-6989.23-2005\', 25000.00, 1), (2, 1, \'Kekeruhan\', \'NTU\', \'Maks 25\', \'SNI 06-6989.25-2005\', 45000.00, 2), (3, 2, \'pH\', \'-\', \'6.5 - 8.5\', \'SNI 6989.11:2019\', 35000.00, 1)',

    'SELECT setval(pg_get_serial_sequence(\'"user_level"\', \'userLevelId\'), COALESCE(MAX("userLevelId"), 1)) FROM "user_level"',
    'SELECT setval(pg_get_serial_sequence(\'"user"\', \'userId\'), COALESCE(MAX("userId"), 1)) FROM "user"',
    'SELECT setval(pg_get_serial_sequence(\'"modul"\', \'modId\'), COALESCE(MAX("modId"), 1)) FROM "modul"',
    'SELECT setval(pg_get_serial_sequence(\'"paket"\', \'paketId\'), COALESCE(MAX("paketId"), 1)) FROM "paket"',
    'SELECT setval(pg_get_serial_sequence(\'"kategori_parameter"\', \'katParamId\'), COALESCE(MAX("katParamId"), 1)) FROM "kategori_parameter"',
    'SELECT setval(pg_get_serial_sequence(\'"parameter_uji"\', \'paramId\'), COALESCE(MAX("paramId"), 1)) FROM "parameter_uji"'
];

try {
    foreach ($queries as $sql) {
        $pdo->exec($sql);
    }
    jsonResponse(true, null, '11 tabel & seeder PostgreSQL berhasil dibuat di Railway');
} catch (Throwable $e) {
    jsonResponse(false, null, 'Error migrasi: ' . $e->getMessage(), 500);
}
grasi: ' . $e->getMessage(), 500);
}
