-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 09, 2026 at 06:37 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_peminjaman_barang`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ajukan_peminjaman` (IN `p_id_user` INT, IN `p_id_barang` INT, IN `p_jumlah` INT, IN `p_tgl_pinjam` DATE, IN `p_tgl_kembali` DATE)   BEGIN
  IF fn_pinjam_aktif(p_id_user) >= 3 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Gagal: Peminjam sudah memiliki 3 peminjaman aktif';
  END IF;

  INSERT INTO peminjaman (id_user, id_barang, jumlah, tgl_pinjam, tgl_kembali_rencana)
  VALUES (p_id_user, p_id_barang, p_jumlah, p_tgl_pinjam, p_tgl_kembali);

  SELECT LAST_INSERT_ID() AS id_peminjaman_baru;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_proses_pengembalian` (IN `p_id_peminjaman` INT, IN `p_id_petugas` INT, IN `p_tgl_kembali` DATE, IN `p_kondisi` VARCHAR(20))   BEGIN
  DECLARE v_status VARCHAR(20);
  DECLARE v_tgl_rencana DATE;
  DECLARE v_jumlah INT;
  DECLARE v_hari INT;
  DECLARE v_denda DECIMAL(10,2);

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;

  SELECT status, tgl_kembali_rencana, jumlah
  INTO v_status, v_tgl_rencana, v_jumlah
  FROM peminjaman
  WHERE id_peminjaman = p_id_peminjaman
  FOR UPDATE;

  IF v_status IS NULL THEN
    ROLLBACK;
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Gagal: Peminjaman tidak ditemukan';
  END IF;

  IF v_status != 'disetujui' THEN
    ROLLBACK;
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Gagal: Status peminjaman harus disetujui';
  END IF;

  SET v_hari = GREATEST(DATEDIFF(p_tgl_kembali, v_tgl_rencana), 0);
  SET v_denda = fn_hitung_denda(v_tgl_rencana, p_tgl_kembali, v_jumlah);

  INSERT INTO pengembalian (
    id_peminjaman, id_petugas, tgl_kembali,
    kondisi_kembali, hari_terlambat, denda
  ) VALUES (
    p_id_peminjaman, p_id_petugas, p_tgl_kembali,
    p_kondisi, v_hari, v_denda
  );

  COMMIT;

  SELECT v_hari AS hari_terlambat, v_denda AS denda;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_setujui_peminjaman` (IN `p_id_peminjaman` INT, IN `p_id_petugas` INT)   BEGIN
  DECLARE v_status VARCHAR(20);
  DECLARE v_jumlah INT;
  DECLARE v_id_barang INT;
  DECLARE v_stok INT;

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;

  SELECT status, jumlah, id_barang
  INTO v_status, v_jumlah, v_id_barang
  FROM peminjaman
  WHERE id_peminjaman = p_id_peminjaman
  FOR UPDATE;

  IF v_status IS NULL THEN
    ROLLBACK;
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'GAGAL: Peminjaman tidak ditemukan';
  END IF;

  IF v_status != 'menunggu' THEN
    ROLLBACK;
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'GAGAL: Status peminjaman bukan menunggu';
  END IF;

  SELECT stok INTO v_stok
  FROM barang
  WHERE id_barang = v_id_barang
  FOR UPDATE;

  IF v_stok < v_jumlah THEN
    ROLLBACK;
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'GAGAL: Stok tidak mencukupi';
  END IF;

  UPDATE barang
  SET stok = stok - v_jumlah
  WHERE id_barang = v_id_barang;

  UPDATE peminjaman
  SET status = 'disetujui',
      id_petugas = p_id_petugas
  WHERE id_peminjaman = p_id_peminjaman;

  COMMIT;
  SELECT 'Berhasil disetujui' AS hasil;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_tolak_peminjaman` (IN `p_id_peminjaman` INT, IN `p_id_petugas` INT, IN `p_catatan` VARCHAR(255))   BEGIN
  DECLARE v_status VARCHAR(20);

  SELECT status INTO v_status
  FROM peminjaman
  WHERE id_peminjaman = p_id_peminjaman;

  IF v_status IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Gagal: Peminjaman tidak ditemukan';
  END IF;

  IF v_status != 'menunggu' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Gagal: Hanya peminjaman berstatus menunggu yang dapat ditolak';
  END IF;

  UPDATE peminjaman
  SET status = 'ditolak',
      id_petugas = p_id_petugas,
      catatan = p_catatan
  WHERE id_peminjaman = p_id_peminjaman;

  SELECT 'Peminjaman berhasil ditolak' AS hasil;
END$$

--
-- Functions
--
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_hitung_denda` (`p_rencana` DATE, `p_kembali` DATE, `p_jumlah` INT) RETURNS DECIMAL(10,2) DETERMINISTIC BEGIN
  DECLARE v_hari INT;
  SET v_hari = DATEDIFF(p_kembali, p_rencana);
  IF v_hari > 0 THEN
    RETURN v_hari * p_jumlah * 2000;
  ELSE
    RETURN 0;
  END IF;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_pinjam_aktif` (`p_id_user` INT) RETURNS INT(11) READS SQL DATA BEGIN
  DECLARE v_jumlah INT;
  SELECT COUNT(*) INTO v_jumlah
  FROM peminjaman
  WHERE id_user = p_id_user
    AND status IN ('menunggu', 'disetujui');
  RETURN v_jumlah;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `barang`
--

CREATE TABLE `barang` (
  `id_barang` int(11) NOT NULL,
  `id_kategori` int(11) NOT NULL,
  `kode_barang` varchar(20) NOT NULL,
  `barcode` varchar(30) DEFAULT NULL,
  `nama_barang` varchar(100) NOT NULL,
  `stok` int(11) NOT NULL DEFAULT 0,
  `kondisi` enum('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik',
  `keterangan` varchar(255) DEFAULT NULL,
  `gambar` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `barang`
--

INSERT INTO `barang` (`id_barang`, `id_kategori`, `kode_barang`, `barcode`, `nama_barang`, `stok`, `kondisi`, `keterangan`, `gambar`) VALUES
(1, 1, 'BRG-001', 'BRG-001', 'Laptop Praktik', 10, 'baik', '', 'uploads/barang/4e5eda0426bbadda71bd84f3a01fdc23.jpg'),
(2, 1, 'BRG-002', 'BRG-002', 'Mouse USB', 15, 'baik', '', 'uploads/barang/f5180ebd8778a469dec0a31148b8205f.jpg'),
(3, 2, 'BRG-003', 'BRG-003', 'Router MikroTik', 5, 'baik', '', 'uploads/barang/30dfb6aba5177bbd5288758e506c57ec.jpg'),
(4, 2, 'BRG-004', 'BRG-004', 'Switch 8 Port', 6, 'baik', '', 'uploads/barang/16a944a88044fa1d42744cc0e9199d96.jpg'),
(5, 2, '512C2248KP05428', 'BRG-005', 'Crimping Tool', 5, 'baik', '', 'uploads/barang/f59b0d788bf33c7ebeb567ae9b847eae.jpg'),
(6, 3, 'BRG-006', 'BRG-006', 'Multimeter Digital', 6, 'baik', '', 'uploads/barang/8a3575c5f61e5c0f28482045234d7d86.jpg'),
(7, 3, 'BRG-007', 'BRG-007', 'Solder Set', 5, 'rusak ringan', '', 'uploads/barang/65d8db7e2dd57196ca8188b2f37550d3.jpg'),
(8, 4, 'BRG-008', 'BRG-008', 'Proyektor', 3, 'baik', '', 'uploads/barang/c8a6248faa283328a4454b4a3d714ffc.jpg');

--
-- Triggers `barang`
--
DELIMITER $$
CREATE TRIGGER `trg_alat_bu_cek_stok` BEFORE UPDATE ON `barang` FOR EACH ROW BEGIN
  IF NEW.stok < 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Stok alat tidak boleh negatif';
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_barang_bi_barcode` BEFORE INSERT ON `barang` FOR EACH ROW BEGIN
  IF NEW.barcode IS NULL OR NEW.barcode = '' THEN
    SET NEW.barcode = NEW.kode_barang;
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int(11) NOT NULL,
  `nama_kategori` varchar(50) NOT NULL,
  `deskripsi` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `deskripsi`) VALUES
(1, 'Komputer', 'Perangkat komputer dan aksesoris'),
(2, 'Jaringan', 'Perangkat jaringan komputer'),
(3, 'Elektronika', 'Peralatan elektronika dan pengukuran'),
(4, 'Presentasi', 'Perangkat presentasi dan multimedia');

-- --------------------------------------------------------

--
-- Table structure for table `log_aktivitas`
--

CREATE TABLE `log_aktivitas` (
  `id_log` int(11) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `aktivitas` varchar(100) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `waktu` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `log_aktivitas`
--

INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES
(1, 1, 'LOGIN', 'Login ke aplikasi', '2026-12-07 04:20:34'),
(2, 1, 'LOGIN', 'Login ke aplikasi', '2026-12-07 04:20:48'),
(3, 1, 'LOGIN', 'Login ke aplikasi', '2026-12-07 04:23:27'),
(4, 1, 'LOGIN', 'Login ke aplikasi', '2026-12-07 04:24:22'),
(5, 1, 'LOGOUT', 'Keluar dari aplikasi', '2026-12-07 04:28:29'),
(6, 1, 'LOGIN', 'Login ke aplikasi', '2026-12-07 04:58:09'),
(7, 3, 'LOGIN', 'Login ke aplikasi', '2026-12-07 04:58:16'),
(8, 3, 'LOGOUT', 'Keluar dari aplikasi', '2026-12-07 05:49:20'),
(9, 1, 'LOGIN', 'Login ke aplikasi', '2026-12-07 05:52:56'),
(10, 1, 'LOGIN', 'Login ke aplikasi', '2026-12-07 05:54:19'),
(11, 1, 'LOGOUT', 'Keluar dari aplikasi', '2026-12-07 05:54:38'),
(12, 2, 'LOGIN', 'Login ke aplikasi', '2026-12-07 05:55:10'),
(13, 2, 'LOGOUT', 'Keluar dari aplikasi', '2026-12-07 05:55:20'),
(14, 1, 'LOGIN', 'Login ke aplikasi', '2026-12-07 05:56:18'),
(15, 1, 'LOGIN', 'Login ke aplikasi', '2026-12-07 06:01:59'),
(16, 1, 'LOGOUT', 'Keluar dari aplikasi', '2026-12-07 06:03:06'),
(17, 3, 'LOGIN', 'Login ke aplikasi', '2026-12-07 06:03:20'),
(18, 2, 'LOGIN', 'Login ke aplikasi', '2026-12-07 06:07:19'),
(19, 1, 'LOGIN', 'Login ke aplikasi', '2026-12-07 06:24:26'),
(20, 1, 'LOGIN', 'Login ke aplikasi', '2026-12-07 06:25:10'),
(21, 2, 'LOGIN', 'Login ke aplikasi', '2026-12-07 06:28:57'),
(22, 1, 'LOGIN', 'Login ke aplikasi', '2026-12-07 06:36:09'),
(23, 1, 'LOGIN', 'Login ke aplikasi', '2026-12-07 06:36:49'),
(24, 1, 'LOGIN', 'Login ke aplikasi', '2026-12-07 06:41:38'),
(25, 1, 'LOGIN', 'Login ke aplikasi', '2026-12-07 06:43:01'),
(26, 1, 'LOGIN', 'Login ke aplikasi', '2026-12-07 06:44:27'),
(27, 2, 'LOGIN', 'Login ke aplikasi', '2026-12-07 06:48:52'),
(28, 2, 'LOGOUT', 'Keluar dari aplikasi', '2026-12-07 06:53:25'),
(29, 1, 'LOGIN', 'Login ke aplikasi', '2026-12-07 23:49:08'),
(30, 1, 'LOGIN', 'Login ke aplikasi', '2026-12-08 00:18:41'),
(31, 1, 'LOGIN', 'Login ke aplikasi', '2026-12-08 00:26:38'),
(32, 1, 'LOGIN', 'Login ke aplikasi', '2026-12-08 00:31:40'),
(33, 1, 'LOGOUT', 'Keluar dari aplikasi', '2026-12-08 00:42:21'),
(34, 1, 'LOGIN', 'Login ke aplikasi', '2026-12-08 00:42:30'),
(35, 3, 'LOGIN', 'Login ke aplikasi', '2026-12-08 00:54:56'),
(36, 1, 'LOGIN', 'Login ke aplikasi', '2026-12-08 01:07:32'),
(37, 1, 'LOGIN', 'Login ke aplikasi', '2026-12-08 01:08:54'),
(38, 1, 'LOGIN', 'Login ke aplikasi', '2026-12-08 01:31:23'),
(39, 1, 'LOGIN', 'Login ke aplikasi', '2026-12-09 00:08:21'),
(40, 1, 'UBAH BARANG', 'Mengubah barang Crimping Tool', '2026-12-09 01:36:34'),
(41, 1, 'UBAH BARANG', 'Mengubah barang Laptop Praktik', '2026-12-09 01:36:44'),
(42, 1, 'UBAH BARANG', 'Mengubah barang Mouse USB', '2026-12-09 01:36:52'),
(43, 1, 'UBAH BARANG', 'Mengubah barang Multimeter Digital', '2026-12-09 01:36:58'),
(44, 1, 'UBAH BARANG', 'Mengubah barang Proyektor', '2026-12-09 01:37:05'),
(45, 1, 'UBAH BARANG', 'Mengubah barang Router MikroTik', '2026-12-09 01:37:12'),
(46, 1, 'UBAH BARANG', 'Mengubah barang Solder Set', '2026-12-09 01:37:20'),
(47, 1, 'UBAH BARANG', 'Mengubah barang Switch 8 Port', '2026-12-09 01:37:28'),
(48, 1, 'UBAH BARANG', 'Mengubah barang Crimping Tool', '2026-12-09 01:58:55'),
(49, 1, 'LOGOUT', 'Keluar dari aplikasi', '2026-12-09 03:39:58'),
(50, 3, 'LOGIN', 'Login ke aplikasi', '2026-12-09 03:40:43'),
(51, 3, 'LOGOUT', 'Keluar dari aplikasi', '2026-12-09 03:44:00'),
(52, 2, 'LOGIN', 'Login ke aplikasi', '2026-12-09 03:44:53'),
(53, 2, 'LOGOUT', 'Keluar dari aplikasi', '2026-12-09 03:45:48'),
(54, 3, 'LOGIN', 'Login ke aplikasi', '2026-12-09 03:46:11'),
(55, 3, 'PENGAJUAN PEMINJAMAN', 'Pengajuan id=1, jumlah=3', '2026-12-09 03:51:54'),
(56, 3, 'LOGOUT', 'Keluar dari aplikasi', '2026-12-09 03:51:57'),
(57, 2, 'LOGIN', 'Login ke aplikasi', '2026-12-09 03:52:25'),
(58, 2, 'STATUS DISETUJUI', 'Perubahan status dari menunggu menjadi disetujui (id_peminjaman=1)', '2026-12-09 03:52:37'),
(59, 2, 'SETUJUI PEMINJAMAN', 'Menyetujui peminjaman id=1', '2026-12-09 03:52:37'),
(60, 2, 'LOGOUT', 'Keluar dari aplikasi', '2026-12-09 04:23:04'),
(61, 2, 'LOGIN', 'Login ke aplikasi', '2026-12-09 04:32:25'),
(62, 2, 'LOGOUT', 'Keluar dari aplikasi', '2026-12-09 05:28:06'),
(63, 2, 'LOGIN', 'Login ke aplikasi', '2026-12-09 05:28:12');

-- --------------------------------------------------------

--
-- Table structure for table `peminjaman`
--

CREATE TABLE `peminjaman` (
  `id_peminjaman` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `id_petugas` int(11) DEFAULT NULL,
  `jumlah` int(11) NOT NULL DEFAULT 1,
  `tgl_pengajuan` datetime NOT NULL DEFAULT current_timestamp(),
  `tgl_pinjam` date NOT NULL,
  `tgl_kembali_rencana` date NOT NULL,
  `status` enum('menunggu','disetujui','ditolak','dikembalikan') NOT NULL DEFAULT 'menunggu',
  `catatan` varchar(255) DEFAULT NULL
) ;

--
-- Dumping data for table `peminjaman`
--

INSERT INTO `peminjaman` (`id_peminjaman`, `id_user`, `id_barang`, `id_petugas`, `jumlah`, `tgl_pengajuan`, `tgl_pinjam`, `tgl_kembali_rencana`, `status`, `catatan`) VALUES
(1, 3, 5, 2, 3, '2026-12-09 10:51:54', '2026-12-09', '2026-12-12', 'disetujui', NULL);

--
-- Triggers `peminjaman`
--
DELIMITER $$
CREATE TRIGGER `trg_peminjaman_ai_log` AFTER INSERT ON `peminjaman` FOR EACH ROW BEGIN
  INSERT INTO log_aktivitas (id_user, aktivitas, keterangan)
  VALUES (
    NEW.id_user,
    'PENGAJUAN PEMINJAMAN',
    CONCAT('Pengajuan id=', NEW.id_peminjaman, ', jumlah=', NEW.jumlah)
  );
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_peminjaman_au_log` AFTER UPDATE ON `peminjaman` FOR EACH ROW BEGIN
  IF OLD.status <> NEW.status THEN
    INSERT INTO log_aktivitas (id_user, aktivitas, keterangan)
    VALUES (
      COALESCE(NEW.id_petugas, NEW.id_user),
      CONCAT('STATUS ', UPPER(NEW.status)),
      CONCAT('Perubahan status dari ', OLD.status, ' menjadi ', NEW.status,
             ' (id_peminjaman=', NEW.id_peminjaman, ')')
    );
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `pengembalian`
--

CREATE TABLE `pengembalian` (
  `id_pengembalian` int(11) NOT NULL,
  `id_peminjaman` int(11) NOT NULL,
  `id_petugas` int(11) NOT NULL,
  `tgl_kembali` date NOT NULL,
  `kondisi_kembali` enum('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik',
  `hari_terlambat` int(11) NOT NULL DEFAULT 0,
  `denda` decimal(10,2) NOT NULL DEFAULT 0.00,
  `catatan` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Triggers `pengembalian`
--
DELIMITER $$
CREATE TRIGGER `trg_pengembalian_ai` AFTER INSERT ON `pengembalian` FOR EACH ROW BEGIN
  DECLARE v_id_barang INT;
  DECLARE v_jumlah INT;

  SELECT id_barang, jumlah
  INTO v_id_barang, v_jumlah
  FROM peminjaman
  WHERE id_peminjaman = NEW.id_peminjaman;

  UPDATE barang
  SET stok = stok + v_jumlah
  WHERE id_barang = v_id_barang;

  UPDATE peminjaman
  SET status = 'dikembalikan'
  WHERE id_peminjaman = NEW.id_peminjaman;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','petugas','peminjam') NOT NULL DEFAULT 'peminjam',
  `no_telp` varchar(15) DEFAULT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama_lengkap`, `username`, `password`, `role`, `no_telp`, `status`, `created_at`) VALUES
(1, 'Administrator', 'admin', '$2y$10$obf9qmH/1jlEgJx4kaE4FeBqPbhgxjRU6qsfc4VBMFvF.jJMLaMbC', 'admin', '081200000001', 'aktif', '2026-12-07 04:17:47'),
(2, 'Budi Petugas', 'petugas1', '$2y$10$gOFeOIIkOBiLBlSrhT7Rx.jJ1EInqBFDf1WKJEMAfN06ZSW664v.G', 'petugas', '081200000002', 'aktif', '2026-12-07 04:17:47'),
(3, 'Siti Aminah', 'siswa1', '$2y$10$XG6c9ZfchHUoJij0.ZhnAOnH7D.bAkTKEDcJ9yx6V4DcWrH3vvqGq', 'peminjam', '081200000003', 'aktif', '2026-12-07 04:17:47'),
(4, 'Andi Pratama', 'siswa2', 'ca82d8a67832679fdc39c9156f087e31236b833ee7371eb3d6e081aeb90016c9', 'peminjam', '081200000004', 'aktif', '2026-12-07 04:17:47');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_inventaris_barang`
-- (See below for the actual view)
--
CREATE TABLE `v_inventaris_barang` (
`id_barang` int(11)
,`kode_barang` varchar(20)
,`barcode` varchar(30)
,`nama_barang` varchar(100)
,`nama_kategori` varchar(50)
,`kondisi` enum('baik','rusak ringan','rusak berat')
,`stok_tersedia` int(11)
,`sedang_dipinjam` decimal(32,0)
,`total_aset` decimal(33,0)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_laporan_peminjaman`
-- (See below for the actual view)
--
CREATE TABLE `v_laporan_peminjaman` (
`id_peminjaman` int(11)
,`peminjam` varchar(100)
,`nama_barang` varchar(100)
,`nama_kategori` varchar(50)
,`jumlah` int(11)
,`tgl_pinjam` date
,`tgl_kembali_rencana` date
,`tgl_kembali` date
,`denda` decimal(10,2)
,`status` enum('menunggu','disetujui','ditolak','dikembalikan')
);

-- --------------------------------------------------------

--
-- Structure for view `v_inventaris_barang`
--
DROP TABLE IF EXISTS `v_inventaris_barang`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_inventaris_barang`  AS SELECT `b`.`id_barang` AS `id_barang`, `b`.`kode_barang` AS `kode_barang`, `b`.`barcode` AS `barcode`, `b`.`nama_barang` AS `nama_barang`, `k`.`nama_kategori` AS `nama_kategori`, `b`.`kondisi` AS `kondisi`, `b`.`stok` AS `stok_tersedia`, coalesce((select sum(`p`.`jumlah`) from `peminjaman` `p` where `p`.`id_barang` = `b`.`id_barang` and `p`.`status` = 'disetujui'),0) AS `sedang_dipinjam`, `b`.`stok`+ coalesce((select sum(`p`.`jumlah`) from `peminjaman` `p` where `p`.`id_barang` = `b`.`id_barang` and `p`.`status` = 'disetujui'),0) AS `total_aset` FROM (`barang` `b` join `kategori` `k` on(`b`.`id_kategori` = `k`.`id_kategori`)) ;

-- --------------------------------------------------------

--
-- Structure for view `v_laporan_peminjaman`
--
DROP TABLE IF EXISTS `v_laporan_peminjaman`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_laporan_peminjaman`  AS SELECT `p`.`id_peminjaman` AS `id_peminjaman`, `u`.`nama_lengkap` AS `peminjam`, `b`.`nama_barang` AS `nama_barang`, `k`.`nama_kategori` AS `nama_kategori`, `p`.`jumlah` AS `jumlah`, `p`.`tgl_pinjam` AS `tgl_pinjam`, `p`.`tgl_kembali_rencana` AS `tgl_kembali_rencana`, `pg`.`tgl_kembali` AS `tgl_kembali`, coalesce(`pg`.`denda`,0) AS `denda`, `p`.`status` AS `status` FROM ((((`peminjaman` `p` join `users` `u` on(`p`.`id_user` = `u`.`id_user`)) join `barang` `b` on(`p`.`id_barang` = `b`.`id_barang`)) join `kategori` `k` on(`b`.`id_kategori` = `k`.`id_kategori`)) left join `pengembalian` `pg` on(`p`.`id_peminjaman` = `pg`.`id_peminjaman`)) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`id_barang`),
  ADD UNIQUE KEY `uq_barang_kode` (`kode_barang`),
  ADD UNIQUE KEY `uq_barang_barcode` (`barcode`),
  ADD KEY `fk_barang_kategori` (`id_kategori`),
  ADD KEY `idx_barang_nama` (`nama_barang`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`),
  ADD UNIQUE KEY `uq_kategori_nama` (`nama_kategori`);

--
-- Indexes for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `fk_log_user` (`id_user`),
  ADD KEY `idx_log_waktu` (`waktu`);

--
-- Indexes for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`id_peminjaman`),
  ADD KEY `fk_peminjaman_user` (`id_user`),
  ADD KEY `fk_peminjaman_barang` (`id_barang`),
  ADD KEY `fk_peminjaman_petugas` (`id_petugas`),
  ADD KEY `idx_peminjaman_status` (`status`);

--
-- Indexes for table `pengembalian`
--
ALTER TABLE `pengembalian`
  ADD PRIMARY KEY (`id_pengembalian`),
  ADD UNIQUE KEY `uq_pengembalian_peminjaman` (`id_peminjaman`),
  ADD KEY `fk_pengembalian_petugas` (`id_petugas`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `uq_users_username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `barang`
--
ALTER TABLE `barang`
  MODIFY `id_barang` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=64;

--
-- AUTO_INCREMENT for table `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `id_peminjaman` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pengembalian`
--
ALTER TABLE `pengembalian`
  MODIFY `id_pengembalian` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `barang`
--
ALTER TABLE `barang`
  ADD CONSTRAINT `fk_barang_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`) ON UPDATE CASCADE;

--
-- Constraints for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD CONSTRAINT `fk_log_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `fk_peminjaman_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_peminjaman_petugas` FOREIGN KEY (`id_petugas`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_peminjaman_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE;

--
-- Constraints for table `pengembalian`
--
ALTER TABLE `pengembalian`
  ADD CONSTRAINT `fk_pengembalian_peminjaman` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pengembalian_petugas` FOREIGN KEY (`id_petugas`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
