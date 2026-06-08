-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 08 Jun 2026 pada 07.59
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
-- Database: `absensi_guru`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `tabel_absensi`
--

CREATE TABLE `tabel_absensi` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `jam_masuk` time DEFAULT NULL,
  `jam_pulang` time DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `jarak` decimal(10,2) DEFAULT NULL,
  `status` enum('Hadir','Terlambat','Tidak Hadir') DEFAULT 'Hadir',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tabel_pengaturan`
--

CREATE TABLE `tabel_pengaturan` (
  `id` int(11) NOT NULL,
  `jam_masuk` time DEFAULT '07:00:00',
  `jam_pulang` time DEFAULT '14:00:00',
  `batas_terlambat` time DEFAULT '07:30:00'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tabel_pengaturan`
--

INSERT INTO `tabel_pengaturan` (`id`, `jam_masuk`, `jam_pulang`, `batas_terlambat`) VALUES
(1, '07:00:00', '14:00:00', '07:30:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tabel_sekolah`
--

CREATE TABLE `tabel_sekolah` (
  `id` int(11) NOT NULL,
  `nama_sekolah` varchar(200) DEFAULT 'SD Negeri 1 Contoh',
  `logo` varchar(255) DEFAULT 'logo-sekolah.png',
  `latitude` decimal(10,7) DEFAULT -6.2000000,
  `longitude` decimal(10,7) DEFAULT 106.8166660,
  `radius` int(11) DEFAULT 100
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tabel_sekolah`
--

INSERT INTO `tabel_sekolah` (`id`, `nama_sekolah`, `logo`, `latitude`, `longitude`, `radius`) VALUES
(1, 'SD Negeri 1 Lembean Timur', 'logo-sekolah.png', 1.2198730, 124.9548600, 100);

-- --------------------------------------------------------

--
-- Struktur dari tabel `tabel_users`
--

CREATE TABLE `tabel_users` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `nip` varchar(20) NOT NULL,
  `jabatan` varchar(100) DEFAULT 'Guru',
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','guru') NOT NULL DEFAULT 'guru',
  `foto` varchar(255) DEFAULT 'default.png',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tabel_users`
--

INSERT INTO `tabel_users` (`id`, `nama`, `nip`, `jabatan`, `username`, `password`, `role`, `foto`, `created_at`) VALUES
(1, 'Administrator', '000000000', 'Guru', 'admin', '$2y$10$juP8s5KcHnQ7hQ5q.4GbzeIMrv7l3nsLwBnm6rTW8PwkaIk3wPRUm', 'admin', 'default.png', '2026-06-08 03:20:06'),
(2, 'Jantje Danny Tulung,S.Pd. M.Pd.', '197002271997021003', 'Kepala Sekolah', 'Jantje1', '$2y$10$bk6DEOz9cwzvJavf0w5f0.5XaMbxZjLGfClVUJr/nY0gn0APqyova', 'guru', 'default.png', '2026-06-08 03:20:06'),
(3, 'Chlaudya Kumontoy', '199206282025212028', 'Tata Usaha', 'Clau1', '$2y$10$XevMDUcSwqO2PX7g4DFCr.RcqFPLY/KbpUufndVctsQ5SaD9Wq5jm', 'guru', 'default.png', '2026-06-08 03:20:06'),
(4, 'Jones A. H. Tairas, M.Si.', '197105172003121003', 'Wakil Kepala Sekolah', 'Jones1', '$2y$10$GOUsReiez/3abYBmlyA1wen6BKAN35bvRYeqij9rwmLCk7LFhiZZy', 'guru', 'default.png', '2026-06-08 03:20:06'),
(5, 'Dra. Erly  J. B. Bolung', '196705202000122003', 'Guru', 'Erly', '$2y$10$ONaaKkdkCLuXeO3k2Pa8C.Wgyuu.0ElQSw1yNGRtCkuIwpHpLqqVu', 'guru', 'default.png', '2026-06-08 03:20:06'),
(6, 'Andrie A. Sagai, S.Pd.', '196704052006041001', 'Guru', 'Andre1', '$2y$10$hYqSAg0V7nWOawvzmEAXeOW7Dr8u3YpfuprP4.uEXJtoQBw4nHM8W', 'guru', 'default.png', '2026-06-08 03:20:06'),
(7, 'Muhammad Arsyad,S.Pd.', '198507172009021003', 'Guru', 'Arsyad1', '$2y$10$GAVFtp0plb3aP5SEopUAPecxbckVIMSSXj438Yp7Vru6kCeY6UUl.', 'guru', 'default.png', '2026-06-08 03:20:06'),
(8, 'Anna  I. Tairas, S.Psi.', '197907122010012005', 'Guru', 'Im1', '$2y$10$d9M2kHRSXnMvlfFm5lE3nuw26.E8RS4iFsxP7ALMOLMmtSoc2NW.O', 'guru', 'default.png', '2026-06-08 03:20:06'),
(9, 'Moreen  F. Lomboan, S.Teol.', '198105262010012004', 'Guru', 'Moren1', '$2y$10$FcjR47aKR9RBiL2BhFMmV.bDc042Mpgahp2R/t6f0M6q2eWGl5m9a', 'guru', 'default.png', '2026-06-08 03:20:06'),
(10, 'Natan Nada Barumbun, S.Pd', '197906032009031001', 'Guru', 'Natan1', '$2y$10$ewMOoQatC7EgC7YW9nXOAOJCIXxpacTmpBnsDd4n/HsdK1S0Qd06a', 'guru', 'default.png', '2026-06-08 03:20:06'),
(11, 'Ireine Agnes Rampisela, M.Pd.', '199008062022212011', 'Guru', 'Iren1', '$2y$10$WMqph2E6dNc7uIIw9EeP8ev71arO.gIAd8ixg6dqOLLoR46QftLrC', 'guru', 'default.png', '2026-06-08 03:20:06'),
(12, 'Rinda  Y. Rompas,S.Pd.', '198206142022212019', 'Guru', 'Rinda1', '$2y$10$2ZosrwPvg3QtKH85nQjEnuYgr82Mkh9pHFfzoHF9nGs9IMx15iaHu', 'guru', 'default.png', '2026-06-08 03:20:06'),
(13, 'Alfian  Walangare, S.Pd.', '198904062023211012', 'Guru', 'Alfian1', '$2y$10$tLEf9ityOSWGZU38ZN1xDegn.1DpEqRGYxWVW/DFBh52VxDJBvFmC', 'guru', 'default.png', '2026-06-08 03:20:06'),
(14, 'Cici Pr. Rondonuwu, S.Pd.', '199111062023212027', 'Guru', 'Cici1', '$2y$10$/FQOwP40bNTeDwXUPiZjW.t8Qoya/Dt30MSjAOZuBG7.E572tkmHS', 'guru', 'default.png', '2026-06-08 03:20:06'),
(15, 'Veronica Sakul, S.Pd.', '199102232023212038', 'Guru', 'Vero1', '$2y$10$LselztM6pMNx.0rU8LlFd.srG8RYf1R1/sSVjuPH7eisnlvVUN7ha', 'guru', 'default.png', '2026-06-08 03:20:06'),
(16, 'Kemri Lomban, S.Pd.', '198808172024212044', 'Guru', 'Kemri1', '$2y$10$8WzHfFSwYPsDaX1XeKyHg.R2gG.r6Xa9lG/0Txn.ggafc/Z1k.K1G', 'guru', 'default.png', '2026-06-08 03:20:06'),
(17, 'Heintje Alexander Matulesy,S.Pd.', '198905172025211064', 'Guru', 'Alex1', '$2y$10$IlWzHld/IN9QEvqh5juedOSlrdwzFWA.5Bz0Oiz8ot9.xSzcHOMDu', 'guru', 'default.png', '2026-06-08 03:20:06'),
(18, 'Trixillia  A. Lompoliu', '199006182025212027', 'Tata Usaha', 'Trix1', '$2y$10$yg9EuaNDTOqmTtcSlg5L5uaPB.VDKFOYRlK5zTJiRbQ8hgfQsOAva', 'guru', 'default.png', '2026-06-08 03:20:06'),
(19, 'Firgiani Pandoh', '199704032025212021', 'Kepala Tata Usaha', 'Igin1', '$2y$10$ws753cRi2ZVkAtXulZ0M6uYyJvXSU5o3dBHuqQxnC/MhMR.tBzs5.', 'guru', 'default.png', '2026-06-08 03:20:06'),
(20, 'Kristian P. Londok', '200110092025211007', 'Tata Usaha', 'Tian1', '$2y$10$aFORE0kBe/BQ5g6hAP7PTOlBch.QGLKuieyex4UMgl7SzbRZkcJoG', 'guru', 'default.png', '2026-06-08 03:20:06');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `tabel_absensi`
--
ALTER TABLE `tabel_absensi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_absen` (`user_id`,`tanggal`);

--
-- Indeks untuk tabel `tabel_pengaturan`
--
ALTER TABLE `tabel_pengaturan`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tabel_sekolah`
--
ALTER TABLE `tabel_sekolah`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tabel_users`
--
ALTER TABLE `tabel_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nip` (`nip`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `tabel_absensi`
--
ALTER TABLE `tabel_absensi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tabel_pengaturan`
--
ALTER TABLE `tabel_pengaturan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `tabel_sekolah`
--
ALTER TABLE `tabel_sekolah`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `tabel_users`
--
ALTER TABLE `tabel_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `tabel_absensi`
--
ALTER TABLE `tabel_absensi`
  ADD CONSTRAINT `tabel_absensi_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `tabel_users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
