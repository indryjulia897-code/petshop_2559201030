-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 12, 2026 at 10:34 AM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `petshop_2559201030`
--

-- --------------------------------------------------------

--
-- Table structure for table `tbl_detail_layanan`
--

CREATE TABLE `tbl_detail_layanan` (
  `id_detail_layanan` varchar(4) NOT NULL,
  `id-penitipan` varchar(4) NOT NULL,
  `id_layanan` varchar(4) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `tarif_saat_transaksi` decimal(10,0) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_detail_layanan`
--

INSERT INTO `tbl_detail_layanan` (`id_detail_layanan`, `id-penitipan`, `id_layanan`, `jumlah`, `tarif_saat_transaksi`) VALUES
('DL01', 'TP01', 'LY01', 1, 45000),
('DL02', 'TP02', 'LY02', 1, 35000),
('DL03', 'TP03', 'LY03', 1, 100000),
('DL04', 'TP04', 'LY04', 1, 85000),
('DL05', 'TP05', 'LY05', 1, 55000);

-- --------------------------------------------------------

--
-- Table structure for table `tbl_hewan_030`
--

CREATE TABLE `tbl_hewan_030` (
  `id_hewan` varchar(4) NOT NULL,
  `id_pemilik` varchar(4) NOT NULL,
  `nama_hewan` varchar(13) NOT NULL,
  `jenis_hewan` varchar(15) NOT NULL,
  `ras` varchar(10) NOT NULL,
  `umur` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_hewan_030`
--

INSERT INTO `tbl_hewan_030` (`id_hewan`, `id_pemilik`, `nama_hewan`, `jenis_hewan`, `ras`, `umur`) VALUES
('HW01', '3006', 'Sapi', 'Sapi_brahman', 'Tropis', 6),
('HW02', '3006', 'Kucing', 'Kucing_persia', 'persia', 2),
('HW03', '3006', 'Anjing', 'Poodie', 'Pomeranian', 4),
('HW04', '3006', 'Ikan', 'Ikan_hias', 'Guppy', 3),
('HW05', '3006', 'Kelinci', 'Kelinci_hias', 'Holland_ho', 3);

-- --------------------------------------------------------

--
-- Table structure for table `tbl_kandang_030`
--

CREATE TABLE `tbl_kandang_030` (
  `id_kandang` varchar(4) NOT NULL,
  `kode_kandang` varchar(4) NOT NULL,
  `kategori` varchar(25) NOT NULL,
  `kapasitas` int(11) NOT NULL,
  `tarif_perhari` decimal(10,0) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_kandang_030`
--

INSERT INTO `tbl_kandang_030` (`id_kandang`, `kode_kandang`, `kategori`, `kapasitas`, `tarif_perhari`) VALUES
('KD01', 'SP01', 'Kandang_sapi', 1, 100000),
('KD02', 'KC02', 'Kandang_kucing', 2, 50000),
('KD03', 'AN03', 'Kandang_anjing', 2, 75000),
('KD04', 'Ik04', 'aquarium_ikan', 1, 85000),
('KD05', 'KE05', 'Kandang_kelinci', 3, 55000);

-- --------------------------------------------------------

--
-- Table structure for table `tbl_layanan_030`
--

CREATE TABLE `tbl_layanan_030` (
  `id_layanan` varchar(4) NOT NULL,
  `nama-layanan` enum('Grooming_sehat/mandi','Penitipan_hewan','Pemeriksaan_hewan','potong_kuku_dan_pembersihan_tellinga','styling_bulu') NOT NULL,
  `tarif` decimal(10,0) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_layanan_030`
--

INSERT INTO `tbl_layanan_030` (`id_layanan`, `nama-layanan`, `tarif`) VALUES
('LY01', 'Grooming_sehat/mandi', 45000),
('LY02', 'Penitipan_hewan', 35000),
('LY03', 'Pemeriksaan_hewan', 100000),
('LY04', 'potong_kuku_dan_pembersihan_tellinga', 15000),
('LY05', 'styling_bulu', 50000);

-- --------------------------------------------------------

--
-- Table structure for table `tbl_pembayaran_030`
--

CREATE TABLE `tbl_pembayaran_030` (
  `id_pembayaran` varchar(4) NOT NULL,
  `id_penitipan` varchar(4) NOT NULL,
  `tgl_pembayaran` date NOT NULL,
  `metode_pembayaran` enum('qris','debit','tunai','e_wallet') NOT NULL,
  `status_pembayaran` enum('sukses','gagal') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_pembayaran_030`
--

INSERT INTO `tbl_pembayaran_030` (`id_pembayaran`, `id_penitipan`, `tgl_pembayaran`, `metode_pembayaran`, `status_pembayaran`) VALUES
('BY01', 'TP01', '2026-11-02', 'qris', 'sukses'),
('BY02', 'TP02', '2026-11-04', 'debit', 'sukses'),
('BY03', 'TP03', '2026-10-05', 'tunai', 'sukses'),
('BY04', 'TP04', '2026-11-04', 'e_wallet', 'sukses'),
('BY05', 'TP05', '2026-11-22', 'debit', 'sukses');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_pemilik_030`
--

CREATE TABLE `tbl_pemilik_030` (
  `id_pemilik` varchar(4) NOT NULL,
  `nama_pemilik` varchar(20) NOT NULL,
  `no_hp` varchar(13) NOT NULL,
  `alamat` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_pemilik_030`
--

INSERT INTO `tbl_pemilik_030` (`id_pemilik`, `nama_pemilik`, `no_hp`, `alamat`) VALUES
('3006', 'indri', '082367227033', 'sindang sari,lampung,utara,kotabumi');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_penitipan_030`
--

CREATE TABLE `tbl_penitipan_030` (
  `id_penitipan` varchar(4) NOT NULL,
  `id_kandang` varchar(4) NOT NULL,
  `id-hewan` varchar(4) NOT NULL,
  `id_petugas` varchar(4) NOT NULL,
  `tgl_masuk` date NOT NULL,
  `tgl_keluar_actual` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_penitipan_030`
--

INSERT INTO `tbl_penitipan_030` (`id_penitipan`, `id_kandang`, `id-hewan`, `id_petugas`, `tgl_masuk`, `tgl_keluar_actual`) VALUES
('TP01', 'KD01', 'HW01', 'PT01', '2026-11-01', '2026-11-02'),
('TP02', 'KD02', 'HW02', 'PT02', '2026-11-03', '2026-11-04'),
('TP03', 'KD03', 'HW03', 'PT03', '2026-10-02', '2026-10-05'),
('TP04', 'KD04', 'HW04', 'PT04', '2026-11-03', '2026-11-04'),
('TP05', 'KD05', 'HW05', 'PT05', '2026-11-21', '2026-11-22');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_petugas_030`
--

CREATE TABLE `tbl_petugas_030` (
  `id_petugas` varchar(4) NOT NULL,
  `nama_petugas` varchar(15) NOT NULL,
  `no_hp` varchar(13) NOT NULL,
  `alamat` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_petugas_030`
--

INSERT INTO `tbl_petugas_030` (`id_petugas`, `nama_petugas`, `no_hp`, `alamat`) VALUES
('PT01', 'Salwahanning', '08235678867', 'Waykanan'),
('PT02', 'Vivialvida', '08987666544', 'Lampung_tengah'),
('PT03', 'Elisadinda', '08972356352', 'SP_sindang'),
('PT04', 'ichaanis', '08637254345', 'sindang_agung'),
('PT05', 'indri', '08976543425', 'Tanjung_raja');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `tbl_detail_layanan`
--
ALTER TABLE `tbl_detail_layanan`
  ADD PRIMARY KEY (`id_detail_layanan`),
  ADD KEY `id-penitipan` (`id-penitipan`) USING BTREE,
  ADD KEY `id_layanan` (`id_layanan`) USING BTREE;

--
-- Indexes for table `tbl_hewan_030`
--
ALTER TABLE `tbl_hewan_030`
  ADD PRIMARY KEY (`id_hewan`),
  ADD KEY `id_pemilik` (`id_pemilik`) USING BTREE;

--
-- Indexes for table `tbl_kandang_030`
--
ALTER TABLE `tbl_kandang_030`
  ADD PRIMARY KEY (`id_kandang`);

--
-- Indexes for table `tbl_layanan_030`
--
ALTER TABLE `tbl_layanan_030`
  ADD PRIMARY KEY (`id_layanan`);

--
-- Indexes for table `tbl_pembayaran_030`
--
ALTER TABLE `tbl_pembayaran_030`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD KEY `id_penitipan` (`id_penitipan`) USING BTREE;

--
-- Indexes for table `tbl_pemilik_030`
--
ALTER TABLE `tbl_pemilik_030`
  ADD PRIMARY KEY (`id_pemilik`);

--
-- Indexes for table `tbl_penitipan_030`
--
ALTER TABLE `tbl_penitipan_030`
  ADD PRIMARY KEY (`id_penitipan`),
  ADD UNIQUE KEY `id-hewan` (`id-hewan`),
  ADD KEY `id_kandang` (`id_kandang`) USING BTREE,
  ADD KEY `id_petugas` (`id_petugas`) USING BTREE;

--
-- Indexes for table `tbl_petugas_030`
--
ALTER TABLE `tbl_petugas_030`
  ADD PRIMARY KEY (`id_petugas`);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `tbl_detail_layanan`
--
ALTER TABLE `tbl_detail_layanan`
  ADD CONSTRAINT `tbl_detail_layanan_ibfk_1` FOREIGN KEY (`id_layanan`) REFERENCES `tbl_layanan_030` (`id_layanan`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `tbl_detail_layanan_ibfk_2` FOREIGN KEY (`id-penitipan`) REFERENCES `tbl_penitipan_030` (`id_penitipan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `tbl_hewan_030`
--
ALTER TABLE `tbl_hewan_030`
  ADD CONSTRAINT `tbl_hewan_030_ibfk_1` FOREIGN KEY (`id_pemilik`) REFERENCES `tbl_pemilik_030` (`id_pemilik`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `tbl_pembayaran_030`
--
ALTER TABLE `tbl_pembayaran_030`
  ADD CONSTRAINT `tbl_pembayaran_030_ibfk_1` FOREIGN KEY (`id_penitipan`) REFERENCES `tbl_penitipan_030` (`id_penitipan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `tbl_penitipan_030`
--
ALTER TABLE `tbl_penitipan_030`
  ADD CONSTRAINT `tbl_penitipan_030_ibfk_1` FOREIGN KEY (`id_kandang`) REFERENCES `tbl_kandang_030` (`id_kandang`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `tbl_penitipan_030_ibfk_2` FOREIGN KEY (`id_petugas`) REFERENCES `tbl_petugas_030` (`id_petugas`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `tbl_penitipan_030_ibfk_3` FOREIGN KEY (`id-hewan`) REFERENCES `tbl_hewan_030` (`id_hewan`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
