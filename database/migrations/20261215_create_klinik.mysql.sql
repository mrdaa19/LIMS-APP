-- Migrasi modul Klinik (MySQL)
-- Tabel master + transaksi permohonan uji klinik.
-- Idempotent: aman dijalankan berulang.

CREATE TABLE IF NOT EXISTS `klinik_dokter` (
  `dokterId` INT NOT NULL AUTO_INCREMENT,
  `dokterNama` VARCHAR(255) NOT NULL,
  `dokterSpesialisasi` VARCHAR(150) NULL,
  `dokterNoHp` VARCHAR(30) NULL,
  `dokterStatus` SMALLINT NOT NULL DEFAULT 1,
  `dokterCreatedAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`dokterId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `klinik_tindakan` (
  `tindakanId` INT NOT NULL AUTO_INCREMENT,
  `tindakanNama` VARCHAR(255) NOT NULL,
  `tindakanKeterangan` TEXT NULL,
  `tindakanStatus` SMALLINT NOT NULL DEFAULT 1,
  `tindakanCreatedAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`tindakanId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `klinik_lokasi_sampel` (
  `lokasiId` INT NOT NULL AUTO_INCREMENT,
  `lokasiNama` VARCHAR(255) NOT NULL,
  `lokasiKeterangan` TEXT NULL,
  `lokasiStatus` SMALLINT NOT NULL DEFAULT 1,
  `lokasiCreatedAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`lokasiId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `klinik_pasien` (
  `pasienId` INT NOT NULL AUTO_INCREMENT,
  `pasienNoRm` VARCHAR(50) NULL,
  `pasienNama` VARCHAR(255) NOT NULL,
  `pasienTglLahir` DATE NULL,
  `pasienUmurTahun` INT NOT NULL DEFAULT 0,
  `pasienUmurBulan` INT NOT NULL DEFAULT 0,
  `pasienUmurHari` INT NOT NULL DEFAULT 0,
  `pasienJenisKelamin` VARCHAR(20) NULL,
  `pasienAlamat` TEXT NULL,
  `pasienNoHp` VARCHAR(30) NULL,
  `pasienWaliNama` VARCHAR(255) NULL,
  `pasienWaliHubungan` VARCHAR(50) NULL,
  `pasienWaliNoHp` VARCHAR(30) NULL,
  `pasienStatus` SMALLINT NOT NULL DEFAULT 1,
  `pasienCreatedAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`pasienId`),
  UNIQUE KEY `uq_klinik_pasien_norm` (`pasienNoRm`),
  KEY `idx_klinik_pasien_nama` (`pasienNama`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `klinik_permintaan` (
  `permintaanId` INT NOT NULL AUTO_INCREMENT,
  `permintaanNoRegister` VARCHAR(50) NULL,
  `permintaanPasienId` INT NOT NULL,
  `permintaanTgl` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `permintaanTglSampling` TIMESTAMP NULL,
  `permintaanDokterId` INT NULL,
  `permintaanDokterNama` VARCHAR(255) NULL,
  `permintaanNoHpPasien` VARCHAR(30) NULL,
  `permintaanLokasiId` INT NULL,
  `permintaanLokasiNama` VARCHAR(255) NULL,
  `permintaanTindakanId` INT NULL,
  `permintaanJenisSpesimen` VARCHAR(150) NULL,
  `permintaanVolumeSpesimen` TEXT NULL,
  `permintaanDiagnosa` TEXT NULL,
  `permintaanPetugasRegistrasiId` INT NULL,
  `permintaanPetugasPenerimaId` INT NULL,
  `permintaanStatus` SMALLINT NOT NULL DEFAULT 0,
  `permintaanPaymentStatus` SMALLINT NOT NULL DEFAULT 0,
  `permintaanPaymentMethod` VARCHAR(50) NULL,
  `permintaanCreatedAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `permintaanCreatedBy` INT NULL,
  PRIMARY KEY (`permintaanId`),
  UNIQUE KEY `uq_klinik_permintaan_noreg` (`permintaanNoRegister`),
  KEY `idx_klinik_permintaan_pasien` (`permintaanPasienId`),
  CONSTRAINT `fk_klinik_permintaan_pasien` FOREIGN KEY (`permintaanPasienId`) REFERENCES `klinik_pasien` (`pasienId`),
  CONSTRAINT `fk_klinik_permintaan_dokter` FOREIGN KEY (`permintaanDokterId`) REFERENCES `klinik_dokter` (`dokterId`),
  CONSTRAINT `fk_klinik_permintaan_lokasi` FOREIGN KEY (`permintaanLokasiId`) REFERENCES `klinik_lokasi_sampel` (`lokasiId`),
  CONSTRAINT `fk_klinik_permintaan_tindakan` FOREIGN KEY (`permintaanTindakanId`) REFERENCES `klinik_tindakan` (`tindakanId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `klinik_permintaan_detail` (
  `detailId` INT NOT NULL AUTO_INCREMENT,
  `detailPermintaanId` INT NOT NULL,
  `detailParamId` INT NULL,
  `detailNamaPemeriksaan` VARCHAR(255) NOT NULL,
  `detailSatuan` VARCHAR(100) NULL,
  `detailBakuMutu` TEXT NULL,
  `detailMetode` TEXT NULL,
  `detailHarga` DECIMAL(12, 2) NOT NULL DEFAULT 0,
  `detailHasil` TEXT NULL,
  `detailMetodeHasil` TEXT NULL,
  `detailWaktuHasil` TIMESTAMP NULL,
  `detailPemeriksa` VARCHAR(255) NULL,
  `detailHasilStatus` SMALLINT NOT NULL DEFAULT 0,
  PRIMARY KEY (`detailId`),
  KEY `idx_klinik_detail_permintaan` (`detailPermintaanId`),
  CONSTRAINT `fk_klinik_detail_permintaan` FOREIGN KEY (`detailPermintaanId`) REFERENCES `klinik_permintaan` (`permintaanId`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `klinik_sampel` (
  `sampelId` INT NOT NULL AUTO_INCREMENT,
  `sampelPermintaanId` INT NOT NULL,
  `sampelNomor` VARCHAR(50) NULL,
  `sampelJenis` VARCHAR(150) NULL,
  `sampelWadah` VARCHAR(150) NULL,
  `sampelVolume` VARCHAR(100) NULL,
  `sampelTglAmbil` DATE NULL,
  `sampelStatus` SMALLINT NOT NULL DEFAULT 0,
  `sampelCatatan` TEXT NULL,
  `sampelCreatedAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`sampelId`),
  UNIQUE KEY `uq_klinik_sampel_nomor` (`sampelNomor`),
  KEY `idx_klinik_sampel_permintaan` (`sampelPermintaanId`),
  CONSTRAINT `fk_klinik_sampel_permintaan` FOREIGN KEY (`sampelPermintaanId`) REFERENCES `klinik_permintaan` (`permintaanId`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
