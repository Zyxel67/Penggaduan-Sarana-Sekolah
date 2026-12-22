-- Run once on an existing database; do not run after importing the updated SQL dump.
CREATE TABLE IF NOT EXISTS `tanggal_pengaduan` (
  `IDPelaporan` int(11) NOT NULL,
  `TanggalLaporan` datetime NOT NULL,
  PRIMARY KEY (`IDPelaporan`),
  KEY `idx_tanggal_pengaduan_tanggal` (`TanggalLaporan`),
  CONSTRAINT `fk_tanggal_pengaduan_laporan`
    FOREIGN KEY (`IDPelaporan`) REFERENCES `inputaspirasi` (`IDPelaporan`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `inputaspirasi`
  ADD COLUMN `TanggalLaporan` datetime DEFAULT NULL AFTER `Foto`,
  ADD KEY `idx_inputaspirasi_tanggal` (`TanggalLaporan`);

UPDATE `inputaspirasi` AS ia
INNER JOIN `tanggal_pengaduan` AS tl ON tl.`IDPelaporan` = ia.`IDPelaporan`
SET ia.`TanggalLaporan` = tl.`TanggalLaporan`
WHERE ia.`TanggalLaporan` IS NULL;

DROP TABLE IF EXISTS `tanggal_pengaduan`;
