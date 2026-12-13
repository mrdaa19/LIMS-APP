CREATE TABLE IF NOT EXISTS `parameter_katalog` (
  `paramKatalogId` INT NOT NULL AUTO_INCREMENT,
  `paramNama` VARCHAR(255) NOT NULL,
  `paramSatuan` VARCHAR(100) NULL,
  `paramBakuMutu` TEXT NULL,
  `paramMetode` TEXT NULL,
  `paramHarga` DECIMAL(12, 2) NOT NULL DEFAULT 0,
  `paramStatus` SMALLINT NOT NULL DEFAULT 1,
  PRIMARY KEY (`paramKatalogId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
