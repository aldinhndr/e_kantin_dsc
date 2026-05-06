-- DATABASE ALMUNA CATERING (FINAL)
Buat database baru: db_almuna_catering
-- Versi: 1.0
-- Dibuat oleh: Aldin Handrian Halawa

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+07:00";

-- 1. TABEL USERS (Menyimpan semua role)
CREATE TABLE `users` (
  `id_user` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','kantin','driver','mahasiswa','dosen') DEFAULT 'mahasiswa',
  `saldo` decimal(10,2) DEFAULT 0.00,
  `pin` varchar(6) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. TABEL MASTER MENU (Resep Makanan)
CREATE TABLE `master_menu` (
  `id_menu` int(11) NOT NULL AUTO_INCREMENT,
  `nama_makanan` varchar(100) NOT NULL,
  `harga_dasar` decimal(10,2) NOT NULL,
  `kategori` enum('makanan','minuman','snack') NOT NULL,
  `kantin` varchar(50) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `rating` float DEFAULT 0,
  PRIMARY KEY (`id_menu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. TABEL JADWAL MENU (Stok Harian)
CREATE TABLE `jadwal_menu` (
  `id_jadwal` int(11) NOT NULL AUTO_INCREMENT,
  `id_menu` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `kuota` int(11) DEFAULT 50,
  `status` enum('BUKA','TUTUP','HABIS') DEFAULT 'BUKA',
  PRIMARY KEY (`id_jadwal`),
  FOREIGN KEY (`id_menu`) REFERENCES `master_menu`(`id_menu`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. TABEL PESANAN (Transaksi)
CREATE TABLE `pesanan` (
  `id_pesanan` int(11) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) NOT NULL,
  `id_jadwal` int(11) NOT NULL,
  `qty` int(11) NOT NULL,
  `total_bayar` decimal(10,2) NOT NULL,
  `status` enum('MENUNGGU_KONFIRMASI','DIPROSES','DIANTAR','SELESAI','DIBATALKAN') DEFAULT 'MENUNGGU_KONFIRMASI',
  `lokasi_antar` varchar(255) DEFAULT '-',
  `metode_pembayaran` varchar(20) DEFAULT 'E-WALLET',
  `waktu_pesan` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id_pesanan`),
  FOREIGN KEY (`id_user`) REFERENCES `users`(`id_user`),
  FOREIGN KEY (`id_jadwal`) REFERENCES `jadwal_menu`(`id_jadwal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. TABEL TOPUP HISTORY (Audit Keuangan)
CREATE TABLE `topup_history` (
  `id_topup` int(11) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) NOT NULL,
  `nominal` decimal(10,2) NOT NULL,
  `status` enum('PENDING','APPROVED','REJECTED') DEFAULT 'PENDING',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id_topup`),
  FOREIGN KEY (`id_user`) REFERENCES `users`(`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- DUMMY DATA (DATA CONTOH) --

-- Akun Default (Pass: 123)
-- Hash untuk '123' adalah $2y$10$X... (Ini contoh hash dummy, baiknya register ulang)
INSERT INTO `users` (`nama`, `email`, `password`, `role`, `saldo`, `pin`) VALUES
('Aldin Admin', 'admin@test.com', '$2y$10$abcdefg1234567890hijk', 'admin', 0, '123456'),
('Ibu Kantin', 'kantin@test.com', '$2y$10$abcdefg1234567890hijk', 'kantin', 0, '123456'),
('Mas Driver', 'driver@test.com', '$2y$10$abcdefg1234567890hijk', 'driver', 0, '123456'),
('Ko Aldin', 'aldin@test.com', '$2y$10$abcdefg1234567890hijk', 'mahasiswa', 500000, '123456');

-- Menu Contoh
INSERT INTO `master_menu` (`nama_makanan`, `harga_dasar`, `kategori`, `kantin`, `foto`) VALUES
('Nasi Goreng Spesial', 15000, 'makanan', 'Kantin Bu Titis', 'assets/img/nasigoreng.jpg'),
('Ayam Bakar Madu', 20000, 'makanan', 'Kantin Berkah', 'assets/img/ayambakar.jpg'),
('Es Teh Manis', 5000, 'minuman', 'Kantin Bu Titis', 'assets/img/esteh.jpg');

-- Jadwal Hari Ini
INSERT INTO `jadwal_menu` (`id_menu`, `tanggal`, `kuota`) VALUES
(1, CURDATE(), 20),
(2, CURDATE(), 15),
(3, CURDATE(), 50);

COMMIT;