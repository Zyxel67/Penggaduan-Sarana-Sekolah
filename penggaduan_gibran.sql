-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 02 Des 2026 pada 02.02
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `penggaduan_gibran`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `admin`
--

CREATE TABLE `admin` (
  `IDA` int(11) NOT NULL,
  `Username` varchar(25) NOT NULL,
  `Password` varchar(255) NOT NULL,
  `Telp` varchar(25) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `Hak` enum('Admin','Petugas','','') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `aspirasi`
--

CREATE TABLE `aspirasi` (
  `IDFeedback` int(11) NOT NULL,
  `IDPelaporan` int(25) NOT NULL,
  `IDA` int(25) NOT NULL,
  `Feedback` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `inputaspirasi`
--

CREATE TABLE `inputaspirasi` (
  `IDPelaporan` int(11) NOT NULL,
  `NIS` int(11) NOT NULL,
  `IDK` int(11) NOT NULL,
  `Lokasi` varchar(200) NOT NULL,
  `Ket` varchar(200) NOT NULL,
  `Status` enum('Menunggu','Proses','Selesai','') NOT NULL,
  `Foto` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `kategori`
--

CREATE TABLE `kategori` (
  `IDK` int(25) NOT NULL,
  `Ket_Kategori` varchar(25) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `siswa`
--

CREATE TABLE `siswa` (
  `NIS` int(25) NOT NULL,
  `Nama` varchar(25) NOT NULL,
  `Telepon` varchar(25) NOT NULL,
  `TglLahir` date DEFAULT NULL,
  `Kelas` varchar(25) NOT NULL,
  `Password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`IDA`);

--
-- Indeks untuk tabel `aspirasi`
--
ALTER TABLE `aspirasi`
  ADD PRIMARY KEY (`IDFeedback`);

--
-- Indeks untuk tabel `inputaspirasi`
--
ALTER TABLE `inputaspirasi`
  ADD PRIMARY KEY (`IDPelaporan`);

--
-- Indeks untuk tabel `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`IDK`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `admin`
--
ALTER TABLE `admin`
  MODIFY `IDA` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `aspirasi`
--
ALTER TABLE `aspirasi`
  MODIFY `IDFeedback` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `inputaspirasi`
--
ALTER TABLE `inputaspirasi`
  MODIFY `IDPelaporan` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `kategori`
--
ALTER TABLE `kategori`
  MODIFY `IDK` int(25) NOT NULL AUTO_INCREMENT;

--
-- Tabel chat laporan dibuat setelah kunci utama inputaspirasi tersedia.
--
CREATE TABLE `chat_laporan` (
  `IDChat` int(11) NOT NULL AUTO_INCREMENT,
  `IDPelaporan` int(11) NOT NULL,
  `IDPengirim` int(11) NOT NULL,
  `PengirimRole` enum('Siswa','Admin','Petugas') NOT NULL,
  `Pesan` text NOT NULL,
  `DibuatPada` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`IDChat`),
  KEY `idx_chat_laporan_thread` (`IDPelaporan`,`DibuatPada`,`IDChat`),
  CONSTRAINT `fk_chat_laporan_pengaduan` FOREIGN KEY (`IDPelaporan`)
    REFERENCES `inputaspirasi` (`IDPelaporan`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
