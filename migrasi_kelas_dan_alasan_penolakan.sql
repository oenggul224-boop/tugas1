-- ============================================================
-- MIGRASI: fitur pilihan kelas + alasan penolakan
-- Jalankan SEKALI di phpMyAdmin (tab SQL) jika database lama sudah ada.
-- Database baru cukup import db_pengaduan_fasilitas_mahasiswa.sql
-- ============================================================

USE `db_pengaduan_fasilitas_mahasiswa`;

CREATE TABLE IF NOT EXISTS `kelas` (
  `id_kelas` int(11) NOT NULL AUTO_INCREMENT,
  `nama_kelas` varchar(50) NOT NULL,
  PRIMARY KEY (`id_kelas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `kelas` (`id_kelas`, `nama_kelas`) VALUES
(1, 'TI-1A'),
(2, 'TI-2B'),
(3, 'SI-3A'),
(4, 'MI-4B'),
(5, 'TK-5A');

ALTER TABLE `pengaduan`
  ADD COLUMN `id_kelas` int(11) DEFAULT NULL AFTER `id_user`,
  ADD COLUMN `alasan_penolakan` text DEFAULT NULL AFTER `status`,
  ADD KEY `id_kelas` (`id_kelas`),
  ADD CONSTRAINT `pengaduan_ibfk_2` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id_kelas`) ON DELETE SET NULL;
