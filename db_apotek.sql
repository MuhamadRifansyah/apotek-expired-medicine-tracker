-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Waktu pembuatan: 16 Jun 2025 pada 04.04
-- Versi server: 5.7.24
-- Versi PHP: 7.2.19

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_apotek`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data untuk tabel `admin`
--

INSERT INTO `admin` (`id`, `username`, `password`) VALUES
(1, 'superadmin', '$2a$12$mGK/5MoZOz1wBNzvl4Q5IO0yw9hjjtW27x3lnzyaD9UKGw5lnX5D6');

-- --------------------------------------------------------

--
-- Struktur dari tabel `apotik`
--

CREATE TABLE `apotik` (
  `id_apotek` int(11) NOT NULL,
  `nama_apotek` varchar(150) NOT NULL,
  `alamat_apotek` varchar(255) NOT NULL,
  `tlp` varchar(15) NOT NULL,
  `nama_pemilik` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data untuk tabel `apotik`
--

INSERT INTO `apotik` (`id_apotek`, `nama_apotek`, `alamat_apotek`, `tlp`, `nama_pemilik`) VALUES
(1, 'Apotek Sehat Sentosa', 'Jl. Merdeka No. 123, Jakarta', '021-555-1234', 'Budi Santoso');

-- --------------------------------------------------------

--
-- Struktur dari tabel `kategori_obat`
--

CREATE TABLE `kategori_obat` (
  `kategori` varchar(100) NOT NULL,
  `tanggal_input` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `dibuat_pada` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data untuk tabel `kategori_obat`
--

INSERT INTO `kategori_obat` (`kategori`, `tanggal_input`, `dibuat_pada`) VALUES
('Obat Bebas', '2025-06-08 13:40:50', '2025-06-08 13:40:50'),
('Obat Bebas Terbatas', '2025-06-08 13:40:54', '2025-06-08 13:40:54'),
('Obat Keras', '2025-06-06 12:54:10', '2025-06-06 12:54:10');

-- --------------------------------------------------------

--
-- Struktur dari tabel `laporan`
--

CREATE TABLE `laporan` (
  `id_laporan` int(11) NOT NULL,
  `id_obat` int(11) DEFAULT NULL,
  `kategori` varchar(100) DEFAULT NULL,
  `nama_obat` varchar(150) DEFAULT NULL,
  `merk_obat` varchar(100) DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `tanggal_kadaluarsa` date DEFAULT NULL,
  `stok` int(11) DEFAULT NULL,
  `batch` varchar(50) DEFAULT NULL,
  `tanggal_laporan` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Struktur dari tabel `obat`
--

CREATE TABLE `obat` (
  `id_obat` int(11) NOT NULL,
  `kategori` varchar(100) DEFAULT NULL,
  `nama_obat` varchar(255) NOT NULL,
  `merk_obat` varchar(100) DEFAULT NULL,
  `tanggal_kadaluarsa` date NOT NULL,
  `reminder_hari` int(11) NOT NULL DEFAULT '30',
  `stok` int(11) NOT NULL,
  `tanggal_input` date DEFAULT NULL,
  `batch` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data untuk tabel `obat`
--

INSERT INTO `obat` (`id_obat`, `kategori`, `nama_obat`, `merk_obat`, `tanggal_kadaluarsa`, `reminder_hari`, `stok`, `tanggal_input`, `batch`) VALUES
(7, 'Obat Bebas', 'Paracetamol 500mg', 'Sanbe Farma', '2027-10-15', 90, 150, '2025-06-08', '0'),
(8, 'Obat Bebas', 'Bodrex', 'Tempo Scan', '2026-08-20', 90, 200, '2025-06-08', '0'),
(9, 'Obat Bebas Terbatas', 'Antimo', 'Phapros', '2025-08-05', 60, 80, '2025-06-08', '0'),
(10, 'Obat Bebas Terbatas', 'Insto Regular', 'Combiphar', '2026-05-10', 60, 120, '2025-06-08', '0'),
(11, 'Obat Keras', 'Amoxicillin 500mg', 'Kimia Farma', '2025-02-28', 30, 75, '2025-06-08', '2'),
(12, 'Obat Keras', 'Asam Mefenamat 500mg', 'Indofarma', '2026-09-30', 30, 95, '2025-06-08', '0'),
(13, 'Obat Bebas', 'Tolak Angin', 'Jamu', '2025-06-14', 30, 22, '2025-06-13', '23');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengaturan_kadaluarsa`
--

CREATE TABLE `pengaturan_kadaluarsa` (
  `id` int(11) NOT NULL,
  `nama_pengaturan` varchar(100) NOT NULL,
  `hari_sebelum_kadaluarsa` int(11) NOT NULL,
  `dibuat_pada` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data untuk tabel `pengaturan_kadaluarsa`
--

INSERT INTO `pengaturan_kadaluarsa` (`id`, `nama_pengaturan`, `hari_sebelum_kadaluarsa`, `dibuat_pada`) VALUES
(1, 'Peringatan Default', 30, '2025-06-06 11:52:46');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indeks untuk tabel `apotik`
--
ALTER TABLE `apotik`
  ADD PRIMARY KEY (`id_apotek`);

--
-- Indeks untuk tabel `kategori_obat`
--
ALTER TABLE `kategori_obat`
  ADD PRIMARY KEY (`kategori`);

--
-- Indeks untuk tabel `laporan`
--
ALTER TABLE `laporan`
  ADD PRIMARY KEY (`id_laporan`),
  ADD KEY `fk_laporan_to_obat` (`id_obat`);

--
-- Indeks untuk tabel `obat`
--
ALTER TABLE `obat`
  ADD PRIMARY KEY (`id_obat`),
  ADD KEY `kategori` (`kategori`);

--
-- Indeks untuk tabel `pengaturan_kadaluarsa`
--
ALTER TABLE `pengaturan_kadaluarsa`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `apotik`
--
ALTER TABLE `apotik`
  MODIFY `id_apotek` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `laporan`
--
ALTER TABLE `laporan`
  MODIFY `id_laporan` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `obat`
--
ALTER TABLE `obat`
  MODIFY `id_obat` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT untuk tabel `pengaturan_kadaluarsa`
--
ALTER TABLE `pengaturan_kadaluarsa`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `laporan`
--
ALTER TABLE `laporan`
  ADD CONSTRAINT `fk_laporan_to_obat` FOREIGN KEY (`id_obat`) REFERENCES `obat` (`id_obat`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `obat`
--
ALTER TABLE `obat`
  ADD CONSTRAINT `obat_ibfk_1` FOREIGN KEY (`kategori`) REFERENCES `kategori_obat` (`kategori`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
