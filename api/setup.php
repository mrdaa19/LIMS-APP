<?php
require_once __DIR__ . '/config/database.php';

if (($_GET['key'] ?? '') !== 'initlims2026') {
    jsonResponse(false, null, 'Akses ditolak', 403);
}

$queries = [
    "SET FOREIGN_KEY_CHECKS = 0",
    "DROP TABLE IF EXISTS `hasil_pemeriksaan`",
    "DROP TABLE IF EXISTS `permintaan_detail`",
    "DROP TABLE IF EXISTS `permintaan_sampel`",
    "DROP TABLE IF EXISTS `permintaan`",
    "DROP TABLE IF EXISTS `parameter_uji`",
    "DROP TABLE IF EXISTS `kategori_parameter`",
    "DROP TABLE IF EXISTS `paket`",
    "DROP TABLE IF EXISTS `user_modul`",
    "DROP TABLE IF EXISTS `modul`",
    "DROP TABLE IF EXISTS `user`",
    "DROP TABLE IF EXISTS `user_level`",

    "CREATE TABLE `user_level` (
      `userLevelId` INT NOT NULL AUTO_INCREMENT,
      `userLevelTitle` VARCHAR(100) NOT NULL,
      PRIMARY KEY (`userLevelId`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE `user` (
      `userId` INT NOT NULL AUTO_INCREMENT,
      `userName` VARCHAR(100) NOT NULL,
      `userNip` VARCHAR(30) DEFAULT NULL,
      `userJabatan` VARCHAR(100) DEFAULT NULL,
      `userUsername` VARCHAR(100) NOT NULL,
      `userPassword` VARCHAR(255) NOT NULL,
      `userLevId` INT DEFAULT 1,
      `userStatus` INT DEFAULT 1,
      `userSavedUserId` INT DEFAULT NULL,
      PRIMARY KEY (`userId`),
      UNIQUE KEY `uq_user_username` (`userUsername`),
      KEY `idx_user_lev_id` (`userLevId`),
      CONSTRAINT `fk_user_level` FOREIGN KEY (`userLevId`) REFERENCES `user_level` (`userLevelId`) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE `modul` (
      `modId` INT NOT NULL AUTO_INCREMENT,
      `modTitle` VARCHAR(100) NOT NULL,
      `modUrl` VARCHAR(100) NOT NULL,
      `modStatus` INT DEFAULT 1,
      PRIMARY KEY (`modId`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE `user_modul` (
      `usmoId` INT NOT NULL AUTO_INCREMENT,
      `usmoUserId` INT NOT NULL,
      `usmoModId` INT NOT NULL,
      PRIMARY KEY (`usmoId`),
      UNIQUE KEY `uq_user_modul` (`usmoUserId`, `usmoModId`),
      KEY `idx_usmo_mod` (`usmoModId`),
      CONSTRAINT `fk_usmo_user` FOREIGN KEY (`usmoUserId`) REFERENCES `user` (`userId`) ON DELETE CASCADE,
      CONSTRAINT `fk_usmo_modul` FOREIGN KEY (`usmoModId`) REFERENCES `modul` (`modId`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE `paket` (
      `paketId` INT NOT NULL AUTO_INCREMENT,
      `paketNama` VARCHAR(255) NOT NULL,
      `paketIcon` VARCHAR(100) DEFAULT 'ti ti-flask',
      `paketWarna` VARCHAR(50) DEFAULT 'primary',
      `paketStatus` INT DEFAULT 1,
      PRIMARY KEY (`paketId`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE `kategori_parameter` (
      `katParamId` INT NOT NULL AUTO_INCREMENT,
      `katParamPaketId` INT NOT NULL,
      `katParamNama` VARCHAR(255) NOT NULL,
      `katParamUrutan` INT DEFAULT 0,
      `katParamStatus` INT DEFAULT 1,
      PRIMARY KEY (`katParamId`),
      KEY `fk_katparam_paket` (`katParamPaketId`),
      CONSTRAINT `fk_katparam_paket` FOREIGN KEY (`katParamPaketId`) REFERENCES `paket` (`paketId`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE `parameter_uji` (
      `paramId` INT NOT NULL AUTO_INCREMENT,
      `paramKatParamId` INT NOT NULL,
      `paramNama` VARCHAR(255) NOT NULL,
      `paramSatuan` VARCHAR(100) DEFAULT NULL,
      `paramBakuMutu` VARCHAR(255) DEFAULT NULL,
      `paramMetode` VARCHAR(255) DEFAULT NULL,
      `paramHarga` DECIMAL(10,2) DEFAULT 0.00,
      `paramUrutan` INT DEFAULT 0,
      `paramStatus` INT DEFAULT 1,
      PRIMARY KEY (`paramId`),
      KEY `fk_param_katparam` (`paramKatParamId`),
      CONSTRAINT `fk_param_katparam` FOREIGN KEY (`paramKatParamId`) REFERENCES `kategori_parameter` (`katParamId`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE `permintaan` (
      `permintaanId` INT NOT NULL AUTO_INCREMENT,
      `permintaanNomor` VARCHAR(50) DEFAULT NULL,
      `permintaanTgl` DATETIME DEFAULT NULL,
      `permintaanTglDiterima` DATETIME DEFAULT NULL,
      `permintaanTglDiperiksa` DATETIME DEFAULT NULL,
      `permintaanNamaPelanggan` VARCHAR(255) DEFAULT NULL,
      `permintaanAlamat` TEXT DEFAULT NULL,
      `permintaanNoRm` VARCHAR(50) DEFAULT NULL,
      `permintaanNoHp` VARCHAR(20) DEFAULT NULL,
      `permintaanLokasiSampel` VARCHAR(255) DEFAULT NULL,
      `permintaanWaktuSampel` DATETIME DEFAULT NULL,
      `permintaanPetugasSampling` VARCHAR(100) DEFAULT NULL,
      `permintaanPetugasSamplingId` INT DEFAULT NULL,
      `permintaanPetugasPengujianId` INT DEFAULT NULL,
      `permintaanJenisSampel` VARCHAR(100) DEFAULT NULL,
      `permintaanWadah` VARCHAR(100) DEFAULT NULL,
      `permintaanVolume` VARCHAR(50) DEFAULT NULL,
      `permintaanStatus` INT DEFAULT 0 COMMENT '0=Draft, 1=Diajukan, 2=Diproses, 3=Selesai',
      `permintaanPaymentStatus` INT DEFAULT 0,
      `permintaanCreatedAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      `permintaanPaymentMethod` VARCHAR(50) DEFAULT NULL,
      `permintaanBakuMutu` TEXT DEFAULT NULL,
      PRIMARY KEY (`permintaanId`),
      UNIQUE KEY `uq_permintaan_nomor` (`permintaanNomor`),
      KEY `idx_permintaan_status` (`permintaanStatus`),
      KEY `idx_permintaan_tgl` (`permintaanTgl`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE `permintaan_sampel` (
      `sampelId` INT NOT NULL AUTO_INCREMENT,
      `permintaanId` INT NOT NULL,
      `sampelNomor` VARCHAR(50) DEFAULT NULL,
      `sampelLokasi` VARCHAR(255) DEFAULT NULL,
      `sampelJenis` VARCHAR(100) DEFAULT NULL,
      `sampelWadah` VARCHAR(100) DEFAULT NULL,
      `sampelVolume` VARCHAR(50) DEFAULT NULL,
      `sampelTglDiterima` DATETIME DEFAULT NULL,
      `sampelPetugasSamplingId` INT DEFAULT NULL,
      `sampelUrutan` INT DEFAULT 0,
      PRIMARY KEY (`sampelId`),
      UNIQUE KEY `uq_sampel_nomor` (`sampelNomor`),
      KEY `permintaanId` (`permintaanId`),
      CONSTRAINT `fk_sampel_permintaan` FOREIGN KEY (`permintaanId`) REFERENCES `permintaan` (`permintaanId`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE `permintaan_detail` (
      `detailId` INT NOT NULL AUTO_INCREMENT,
      `permintaanId` INT NOT NULL,
      `sampelId` INT DEFAULT NULL,
      `paramId` INT NOT NULL,
      `detailSatuan` VARCHAR(100) DEFAULT NULL,
      `detailBakuMutu` VARCHAR(255) DEFAULT NULL,
      `detailHarga` DECIMAL(10,2) DEFAULT 0.00,
      PRIMARY KEY (`detailId`),
      KEY `permintaanId` (`permintaanId`),
      KEY `sampelId` (`sampelId`),
      KEY `paramId` (`paramId`),
      CONSTRAINT `fk_detail_permintaan` FOREIGN KEY (`permintaanId`) REFERENCES `permintaan` (`permintaanId`) ON DELETE CASCADE,
      CONSTRAINT `fk_detail_sampel` FOREIGN KEY (`sampelId`) REFERENCES `permintaan_sampel` (`sampelId`) ON DELETE CASCADE,
      CONSTRAINT `fk_detail_param` FOREIGN KEY (`paramId`) REFERENCES `parameter_uji` (`paramId`) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE `hasil_pemeriksaan` (
      `hasilId` INT NOT NULL AUTO_INCREMENT,
      `permintaanDetailId` INT NOT NULL,
      `hasilNilai` VARCHAR(255) DEFAULT NULL,
      `hasilMetode` VARCHAR(100) DEFAULT NULL,
      `hasilWaktu` DATETIME DEFAULT NULL,
      `hasilPemeriksa` VARCHAR(100) DEFAULT NULL,
      `hasilStatus` INT DEFAULT 0 COMMENT '0=Draft, 1=Final',
      PRIMARY KEY (`hasilId`),
      UNIQUE KEY `uq_hasil_detail` (`permintaanDetailId`),
      CONSTRAINT `fk_hasil_detail` FOREIGN KEY (`permintaanDetailId`) REFERENCES `permintaan_detail` (`detailId`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "INSERT INTO `user_level` (`userLevelId`, `userLevelTitle`) VALUES
      (1, 'Administrator'), (2, 'Analis Laboratorium'), (3, 'Petugas Loket & Kasir')",

    "INSERT INTO `user` (`userId`, `userName`, `userNip`, `userJabatan`, `userUsername`, `userPassword`, `userLevId`, `userStatus`) VALUES
      (1, 'Administrator LIMS', '199001012020011001', 'Kepala Lab', 'admin', '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 1)",

    "INSERT INTO `modul` (`modId`, `modTitle`, `modUrl`, `modStatus`) VALUES
      (1, 'Dashboard', 'dashboard', 1),
      (2, 'Master Paket & Parameter', 'master-parameter', 1),
      (3, 'Permintaan Uji', 'permintaan-baru', 1),
      (4, 'Input Hasil Lab', 'antrean-pengujian', 1),
      (5, 'Pembayaran & LHU', 'pembayaran-lhu', 1),
      (6, 'Manajemen User', 'manajemen-user', 1)",

    "INSERT INTO `user_modul` (`usmoUserId`, `usmoModId`) VALUES (1,1),(1,2),(1,3),(1,4),(1,5),(1,6)",

    "INSERT INTO `paket` (`paketId`, `paketNama`, `paketIcon`, `paketWarna`, `paketStatus`) VALUES
      (1, 'Uji Kualitas Air Bersih', 'ti ti-droplet', 'primary', 1),
      (2, 'Uji Air Limbah (IPAL)', 'ti ti-flask', 'success', 1)",

    "INSERT INTO `kategori_parameter` (`katParamId`, `katParamPaketId`, `katParamNama`, `katParamUrutan`) VALUES
      (1, 1, 'Parameter Fisika', 1), (2, 1, 'Parameter Kimia', 2)",

    "INSERT INTO `parameter_uji` (`paramId`, `paramKatParamId`, `paramNama`, `paramSatuan`, `paramBakuMutu`, `paramMetode`, `paramHarga`, `paramUrutan`) VALUES
      (1, 1, 'Suhu', '°C', 'Suhu udara ± 3', 'SNI 06-6989.23-2005', 25000.00, 1),
      (2, 1, 'Kekeruhan', 'NTU', 'Maks 25', 'SNI 06-6989.25-2005', 45000.00, 2),
      (3, 2, 'pH', '-', '6.5 - 8.5', 'SNI 6989.11:2019', 35000.00, 1)",

    "SET FOREIGN_KEY_CHECKS = 1"
];

try {
    foreach ($queries as $sql) {
        $pdo->exec($sql);
    }
    jsonResponse(true, null, '11 tabel dan seeder LIMS berhasil dibuat di Railway');
} catch (Throwable $e) {
    jsonResponse(false, null, 'Error migrasi: ' . $e->getMessage(), 500);
}
