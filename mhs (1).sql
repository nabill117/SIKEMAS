-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 02 Okt 2025 pada 08.06
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `mhs`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `audit_log_pembayaran`
--

CREATE TABLE `audit_log_pembayaran` (
  `id` int(11) NOT NULL,
  `no_transaksi` varchar(20) DEFAULT NULL,
  `action_type` varchar(10) DEFAULT NULL,
  `old_nominal` decimal(15,2) DEFAULT NULL,
  `new_nominal` decimal(15,2) DEFAULT NULL,
  `change_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `user` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `biaya`
--

CREATE TABLE `biaya` (
  `id_biaya` varchar(20) NOT NULL,
  `nama_biaya` varchar(50) NOT NULL,
  `jumlah_biaya` decimal(15,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `biaya`
--

INSERT INTO `biaya` (`id_biaya`, `nama_biaya`, `jumlah_biaya`) VALUES
('PENDAFTARAN', 'Biaya Pendaftaran', 250000.00),
('UJIAN', 'Biaya Ujian', 150000.00),
('UKT', 'Uang Kuliah Tunggal', 5000000.00),
('WISUDA', 'Biaya Wisuda', 750000.00);

-- --------------------------------------------------------

--
-- Struktur dari tabel `mahasiswa`
--

CREATE TABLE `mahasiswa` (
  `nim` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `alamat` text DEFAULT NULL,
  `jurusan` varchar(50) DEFAULT NULL,
  `no_hp` varchar(15) DEFAULT NULL,
  `jenjang` enum('D3','D4','S1','S2','S3') DEFAULT NULL,
  `total_bayar` decimal(15,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `mahasiswa`
--

INSERT INTO `mahasiswa` (`nim`, `nama`, `alamat`, `jurusan`, `no_hp`, `jenjang`, `total_bayar`) VALUES
('098765432', 'riko', 'Makam', 'pertanian', '085865994092', 'S1', 250000.00),
('123456789', 'bakul rames', 'makam selatan', 'teknik sipil jir', '081234567890', 'D3', 200000.00),
('202301001', 'Fardhan', 'Makam', 'Teknik Informatika', '081234567890', 'S1', 0.00),
('202301002', 'Nabil', 'Sumampir', 'Manajemen', '081298765432', 'S1', 0.00),
('202302001', 'Ejii', 'Purbalingga', 'Akuntansi', '081345678901', 'D3', 100000.00);

-- --------------------------------------------------------

--
-- Struktur dari tabel `pembayaran`
--

CREATE TABLE `pembayaran` (
  `no_transaksi` varchar(20) NOT NULL,
  `id_biaya` varchar(20) DEFAULT NULL,
  `nominal_bayar` decimal(15,2) NOT NULL,
  `tgl_bayar` date NOT NULL,
  `nim` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pembayaran`
--

INSERT INTO `pembayaran` (`no_transaksi`, `id_biaya`, `nominal_bayar`, `tgl_bayar`, `nim`) VALUES
('TRX001', 'PENDAFTARAN', 250000.00, '2023-01-15', '202301001'),
('TRX002', 'UKT', 5000000.00, '2023-02-01', '202301001'),
('TRX003', 'PENDAFTARAN', 250000.00, '2023-01-20', '202301002'),
('TRX004', 'UJIAN', 150000.00, '2023-06-10', '202301001'),
('TRX202509300001', 'PENDAFTARAN', 100000.00, '2025-09-30', '202302001'),
('TRX202509300002', 'PENDAFTARAN', 200000.00, '2025-09-30', '123456789'),
('TRX202510010001', 'PENDAFTARAN', 250000.00, '2025-10-01', '098765432');

--
-- Trigger `pembayaran`
--
DELIMITER $$
CREATE TRIGGER `audit_pembayaran_update` AFTER UPDATE ON `pembayaran` FOR EACH ROW BEGIN
    IF OLD.nominal_bayar != NEW.nominal_bayar THEN
        INSERT INTO audit_log_pembayaran 
        (no_transaksi, action_type, old_nominal, new_nominal, user)
        VALUES 
        (NEW.no_transaksi, 'UPDATE', OLD.nominal_bayar, NEW.nominal_bayar, USER());
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `prevent_duplicate_payment` BEFORE INSERT ON `pembayaran` FOR EACH ROW BEGIN
    DECLARE payment_count INT;
    
    SELECT COUNT(*) INTO payment_count 
    FROM pembayaran 
    WHERE nim = NEW.nim 
    AND id_biaya = NEW.id_biaya 
    AND YEAR(tgl_bayar) = YEAR(NEW.tgl_bayar);
    
    IF payment_count > 0 AND NEW.id_biaya = 'UKT' THEN
        SIGNAL SQLSTATE '45000' 
        SET MESSAGE_TEXT = 'Mahasiswa sudah melakukan pembayaran UKT untuk tahun ini';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `update_total_payment` AFTER INSERT ON `pembayaran` FOR EACH ROW BEGIN
    UPDATE mahasiswa 
    SET total_bayar = total_bayar + NEW.nominal_bayar
    WHERE nim = NEW.nim;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `update_total_payment_on_delete` AFTER DELETE ON `pembayaran` FOR EACH ROW BEGIN
    UPDATE mahasiswa 
    SET total_bayar = total_bayar - OLD.nominal_bayar
    WHERE nim = OLD.nim;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `update_total_payment_on_update` AFTER UPDATE ON `pembayaran` FOR EACH ROW BEGIN
    UPDATE mahasiswa 
    SET total_bayar = total_bayar - OLD.nominal_bayar + NEW.nominal_bayar
    WHERE nim = NEW.nim;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `user`
--

CREATE TABLE `user` (
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `user`
--

INSERT INTO `user` (`username`, `password`, `nama`) VALUES
('admin', 'admin123', 'Administrator Sistem'),
('keuangan', 'keuangan123', 'Staff Keuangan'),
('operator', 'operator123', 'Operator Sistem');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `audit_log_pembayaran`
--
ALTER TABLE `audit_log_pembayaran`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `biaya`
--
ALTER TABLE `biaya`
  ADD PRIMARY KEY (`id_biaya`);

--
-- Indeks untuk tabel `mahasiswa`
--
ALTER TABLE `mahasiswa`
  ADD PRIMARY KEY (`nim`);

--
-- Indeks untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`no_transaksi`),
  ADD KEY `id_biaya` (`id_biaya`),
  ADD KEY `nim` (`nim`);

--
-- Indeks untuk tabel `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`username`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `audit_log_pembayaran`
--
ALTER TABLE `audit_log_pembayaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `pembayaran_ibfk_1` FOREIGN KEY (`id_biaya`) REFERENCES `biaya` (`id_biaya`),
  ADD CONSTRAINT `pembayaran_ibfk_2` FOREIGN KEY (`nim`) REFERENCES `mahasiswa` (`NIM`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
