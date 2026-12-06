-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 03, 2026 at 10:58 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_mvvm`
--

-- --------------------------------------------------------

--
-- Table structure for table `distribusi_darah`
--

CREATE TABLE `distribusi_darah` (
  `id_distribusi` varchar(12) NOT NULL,
  `no_kantong` varchar(15) NOT NULL,
  `id_rs` varchar(10) NOT NULL,
  `nama_pasien` varchar(100) NOT NULL,
  `tgl_kirim` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `petugas_jaga` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `distribusi_darah`
--

INSERT INTO `distribusi_darah` (`id_distribusi`, `no_kantong`, `id_rs`, `nama_pasien`, `tgl_kirim`, `petugas_jaga`) VALUES
('DST-001', 'KTG-001', 'RS-001', 'Fauzi', '2025-08-07 03:30:00', 'Maulana, A.Md.Kes');

-- --------------------------------------------------------

--
-- Table structure for table `kantong_darah`
--

CREATE TABLE `kantong_darah` (
  `no_kantong` varchar(100) NOT NULL,
  `id_pendonor` varchar(100) NOT NULL,
  `komponen` varchar(20) NOT NULL,
  `volume_ml` int NOT NULL,
  `tgl_ambil` date NOT NULL,
  `tgl_kedaluwarsa` date NOT NULL,
  `status_uji_lab` varchar(15) DEFAULT 'Proses',
  `status_stok` varchar(15) DEFAULT 'Tersedia'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `kantong_darah`
--

INSERT INTO `kantong_darah` (`no_kantong`, `id_pendonor`, `komponen`, `volume_ml`, `tgl_ambil`, `tgl_kedaluwarsa`, `status_uji_lab`, `status_stok`) VALUES
('KTG-001', 'DNR-001', 'PRC', 350, '2025-08-06', '2025-09-17', 'Lolos', 'Terkirim'),
('KTG-002', 'DNR-002', 'Whole Blood', 450, '2026-10-15', '2026-11-19', 'Lolos', 'Tersedia'),
('KTG-003', 'DNR-003', 'Trombosit', 250, '2026-02-01', '2026-02-06', 'Proses', 'Tersedia');

-- --------------------------------------------------------

--
-- Table structure for table `pendonor`
--

CREATE TABLE `pendonor` (
  `id_pendonor` varchar(100) NOT NULL,
  `nama_pendonor` varchar(100) NOT NULL,
  `gol_darah` varchar(2) NOT NULL,
  `rhesus` char(1) NOT NULL,
  `no_hp` varchar(20) NOT NULL,
  `tgl_donor` date DEFAULT NULL
) ;

--
-- Dumping data for table `pendonor`
--

INSERT INTO `pendonor` (`id_pendonor`, `nama_pendonor`, `gol_darah`, `rhesus`, `no_hp`, `tgl_donor`) VALUES
('DNR-001', 'Arif', 'A', '+', '081765252789', '2025-08-06'),
('DNR-002', 'Alex', 'O', '-', '081234567890', '2026-10-15'),
('DNR-003', 'Tasya', 'B', '-', '081907654786', '2026-02-01'),
('DNR-004', 'Wati', 'AB', '+', '081427833778', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `rumah_sakit`
--

CREATE TABLE `rumah_sakit` (
  `id_rs` varchar(100) NOT NULL,
  `nama_rs` varchar(100) NOT NULL,
  `kota` varchar(100) NOT NULL,
  `kontak_bank_darah` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `rumah_sakit`
--

INSERT INTO `rumah_sakit` (`id_rs`, `nama_rs`, `kota`, `kontak_bank_darah`) VALUES
('RS-001', 'RS Advent Bandung', 'Bandung', '022-2034386'),
('RS-002', 'RSUP Dr. Hasan Sadikin', 'Bandung', '022-2034953');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `distribusi_darah`
--
ALTER TABLE `distribusi_darah`
  ADD PRIMARY KEY (`id_distribusi`),
  ADD UNIQUE KEY `no_kantong` (`no_kantong`),
  ADD KEY `fk_rs_distribusi` (`id_rs`);

--
-- Indexes for table `kantong_darah`
--
ALTER TABLE `kantong_darah`
  ADD PRIMARY KEY (`no_kantong`),
  ADD KEY `fk_donor_kantong` (`id_pendonor`);

--
-- Indexes for table `pendonor`
--
ALTER TABLE `pendonor`
  ADD PRIMARY KEY (`id_pendonor`);

--
-- Indexes for table `rumah_sakit`
--
ALTER TABLE `rumah_sakit`
  ADD PRIMARY KEY (`id_rs`);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `distribusi_darah`
--
ALTER TABLE `distribusi_darah`
  ADD CONSTRAINT `fk_kantong_distribusi` FOREIGN KEY (`no_kantong`) REFERENCES `kantong_darah` (`no_kantong`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_rs_distribusi` FOREIGN KEY (`id_rs`) REFERENCES `rumah_sakit` (`id_rs`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `kantong_darah`
--
ALTER TABLE `kantong_darah`
  ADD CONSTRAINT `fk_donor_kantong` FOREIGN KEY (`id_pendonor`) REFERENCES `pendonor` (`id_pendonor`) ON DELETE RESTRICT ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
