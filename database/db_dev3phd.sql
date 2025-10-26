-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 26 Okt 2025 pada 19.24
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
-- Database: `db_dev3phd`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `limit_packages`
--

CREATE TABLE `limit_packages` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL COMMENT 'e.g., Paket Hemat',
  `limit_amount` int(11) NOT NULL COMMENT 'Jumlah limit. Gunakan -1 untuk unlimited',
  `price` int(11) NOT NULL COMMENT 'Harga dalam IDR, e.g., 20000',
  `description` varchar(255) NOT NULL COMMENT 'Deskripsi paket',
  `color_hex` varchar(10) NOT NULL COMMENT 'e.g., #4C7F2F',
  `tag_text` varchar(50) NOT NULL COMMENT 'e.g., Best Value',
  `is_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1 = Tampilkan, 0 = Sembunyikan',
  `sort_order` int(11) NOT NULL DEFAULT 0 COMMENT 'Untuk mengurutkan tampilan'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `limit_packages`
--

INSERT INTO `limit_packages` (`id`, `name`, `limit_amount`, `price`, `description`, `color_hex`, `tag_text`, `is_active`, `sort_order`) VALUES
(1, 'Paket Hemat', 100, 1, 'Cocok untuk pengguna kasual dan mencoba tools baru.', '#4C7F2F', 'Best Value', 1, 10),
(2, 'Paket Standar', 500, 80000, 'Pilihan populer untuk proyek bulanan dan penggunaan reguler.', '#3498DB', 'Populer', 1, 20),
(3, 'Paket Pro', 1000, 180000, 'Ideal untuk beban kerja tinggi dan tim kecil yang membutuhkan banyak akses.', '#854F2B', 'Premium', 1, 30),
(4, 'Unlimited', -1, 250000, 'Akses penuh tanpa batas pemakaian selama 30 hari penuh!', '#B73B21', 'Ultimate', 1, 40);

-- --------------------------------------------------------

--
-- Struktur dari tabel `payment_accounts`
--

CREATE TABLE `payment_accounts` (
  `id` int(10) UNSIGNED NOT NULL,
  `account_name` varchar(150) NOT NULL COMMENT 'Nama pemilik akun/rekening (misalnya: PT dev3phd).',
  `account_number` varchar(100) NOT NULL COMMENT 'Nomor rekening atau nomor telepon E-Wallet.',
  `bank_or_provider` varchar(50) NOT NULL COMMENT 'Nama bank, provider E-Wallet (misalnya: BCA, Mandiri, Dana, GoPay).',
  `account_type` enum('BANK','EWALLET','QRIS') NOT NULL COMMENT 'Tipe layanan pembayaran.',
  `is_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Status ketersediaan akun (Aktif/Tidak Aktif).',
  `is_default` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Apakah ini adalah metode utama/default.',
  `payment_notes` varchar(255) DEFAULT NULL COMMENT 'Keterangan tambahan, cth: +PPN 11%',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `payment_accounts`
--

INSERT INTO `payment_accounts` (`id`, `account_name`, `account_number`, `bank_or_provider`, `account_type`, `is_active`, `is_default`, `payment_notes`, `created_at`, `updated_at`) VALUES
(1, 'Deftri Prihandaru', '901050687689', 'Sea Bank', 'BANK', 1, 1, NULL, '2025-10-25 23:31:07', '2025-10-25 23:31:07'),
(2, 'Deftri Prihandaru', '082278052962', 'DANA', 'EWALLET', 1, 1, NULL, '2025-10-26 15:18:01', '2025-10-26 15:18:01');

-- --------------------------------------------------------

--
-- Struktur dari tabel `post`
--

CREATE TABLE `post` (
  `id` int(11) UNSIGNED NOT NULL COMMENT 'Kunci utama unik untuk setiap postingan',
  `nama_gambar` varchar(255) NOT NULL COMMENT 'Nama deskriptif untuk gambar (misal: Background Login V1)',
  `link_gambar` varchar(512) NOT NULL COMMENT 'Path URL relatif ke gambar di server (misal: /upload/page-login/bg-v1.jpg)',
  `tanggal_diupload` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Waktu postingan diunggah pertama kali',
  `tanggal_expired` datetime DEFAULT NULL COMMENT 'Waktu postingan akan kedaluwarsa dan tidak lagi ditampilkan (NULL jika tidak ada expired)',
  `jenis_post` enum('page_login','berita','iklan','pengumuman','sidebar_header') DEFAULT NULL,
  `status` enum('active','pending','nonaktif') NOT NULL DEFAULT 'pending' COMMENT 'Status tampilan: active, pending, atau nonaktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Tabel untuk konten gambar dan link untuk halaman depan/sidebar.';

--
-- Dumping data untuk tabel `post`
--

INSERT INTO `post` (`id`, `nama_gambar`, `link_gambar`, `tanggal_diupload`, `tanggal_expired`, `jenis_post`, `status`) VALUES
(12, 'wa', '/upload/page-login/page_login_20251025230324_68fd3b1c5dd77.jpeg', '2025-10-25 21:03:24', '2025-10-27 04:03:00', 'page_login', 'active'),
(13, 'BAW', '/upload/sidebar-header/post_edit_68fe2735e054b.png', '2025-10-26 13:34:10', '2025-10-31 20:34:00', 'sidebar_header', 'active');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tools`
--

CREATE TABLE `tools` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `url` varchar(255) NOT NULL,
  `limit_cost` int(5) UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Biaya limit per 1x penggunaan tools',
  `is_active` enum('active','nonaktif') NOT NULL DEFAULT 'active' COMMENT 'Status Tools (Active/Nonaktif)',
  `icon` varchar(50) DEFAULT NULL,
  `usage_count` int(11) NOT NULL DEFAULT 0 COMMENT 'Jumlah klik/penggunaan tool'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tools`
--

INSERT INTO `tools` (`id`, `name`, `description`, `url`, `limit_cost`, `is_active`, `icon`, `usage_count`) VALUES
(4, 'SPPD GENERATOR', 'wa', '/tools/was.php', 1000, 'active', '', 4),
(5, 'RKA CONVERT TO EXCEL', 'wa', '/tools/wa.php', 1, 'active', '', 8);

-- --------------------------------------------------------

--
-- Struktur dari tabel `transactions`
--

CREATE TABLE `transactions` (
  `id` int(10) UNSIGNED NOT NULL,
  `invoice_id` varchar(100) NOT NULL COMMENT 'ID Invoice unik yang dibuat oleh sistem atau Payment Gateway.',
  `user_id` int(10) UNSIGNED NOT NULL COMMENT 'ID pengguna yang melakukan pembelian. Harus merujuk ke tabel users.',
  `package_name` varchar(100) NOT NULL COMMENT 'Nama paket limit yang dibeli (e.g., Paket Hemat, Unlimited).',
  `limit_purchased` int(10) UNSIGNED NOT NULL COMMENT 'Jumlah limit yang dibeli dalam paket ini (e.g., 100, 500, 1000).',
  `price` int(10) UNSIGNED NOT NULL COMMENT 'Harga total paket dalam Rupiah (e.g., 20000).',
  `payment_method` varchar(50) NOT NULL COMMENT 'Metode pembayaran yang dipilih (e.g., qris, bank_transfer).',
  `status` enum('PENDING','SUCCESS','EXPIRED','FAILED') NOT NULL DEFAULT 'PENDING' COMMENT 'Status transaksi saat ini.',
  `created_at` datetime NOT NULL COMMENT 'Waktu transaksi dicatat pertama kali.',
  `paid_at` datetime DEFAULT NULL COMMENT 'Waktu pembayaran diverifikasi dan berhasil.',
  `pg_data` text DEFAULT NULL COMMENT 'Data respons mentah dari Payment Gateway (untuk debugging).'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `transactions`
--

INSERT INTO `transactions` (`id`, `invoice_id`, `user_id`, `package_name`, `limit_purchased`, `price`, `payment_method`, `status`, `created_at`, `paid_at`, `pg_data`) VALUES
(5, 'INV-68FE45A093263-6', 6, 'Paket Hemat', 100, 1, '0', 'SUCCESS', '2025-10-26 23:00:32', '2025-10-26 17:00:42', '{\"approved_by\":\"admin\"}');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','user','superuser') NOT NULL DEFAULT 'user',
  `sub_role` varchar(100) DEFAULT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `foto_profil` varchar(255) DEFAULT 'default.png',
  `limit_tools` int(11) NOT NULL DEFAULT 100,
  `metode_login` varchar(50) DEFAULT NULL,
  `session_token` varchar(255) DEFAULT NULL,
  `token_expired` datetime DEFAULT NULL,
  `reset_token` varchar(255) DEFAULT NULL,
  `status_online` tinyint(1) NOT NULL DEFAULT 0,
  `provinsi` varchar(100) DEFAULT NULL,
  `kabupaten` varchar(100) DEFAULT NULL,
  `tanggal_dibuat` timestamp NOT NULL DEFAULT current_timestamp(),
  `visit_count` int(11) NOT NULL DEFAULT 0 COMMENT 'Jumlah total kunjungan user',
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `verification_code` varchar(60) DEFAULT NULL,
  `bank_name` varchar(100) DEFAULT NULL COMMENT 'Nama Bank untuk keperluan refund atau verifikasi',
  `bank_account_number` varchar(50) DEFAULT NULL COMMENT 'Nomor Rekening Bank untuk keperluan refund atau verifikasi'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `role`, `sub_role`, `no_hp`, `foto_profil`, `limit_tools`, `metode_login`, `session_token`, `token_expired`, `reset_token`, `status_online`, `provinsi`, `kabupaten`, `tanggal_dibuat`, `visit_count`, `status`, `verification_code`, `bank_name`, `bank_account_number`) VALUES
(1, 'admin', 'deftriprihandaru.az@gmail.com', '$2y$10$SEUnBETLW8FmsoFCyfu7CeJvUaNxCBcjtI5D0Hf.DpU./M7Kur1qG', 'admin', NULL, '', 'default.png', 100, NULL, NULL, NULL, NULL, 0, NULL, NULL, '2025-10-25 15:59:54', 341, 'active', NULL, '', ''),
(3, 'def', 'prihandaru29122003@gmail.com', '$2y$10$Abjtr0GKq3kBLMiHkypeoOj9C4uZoqqif1tO2pLMY2R/PGAaT8eXi', 'user', NULL, '', 'default.png', 588, NULL, NULL, NULL, NULL, 0, NULL, NULL, '2025-10-25 18:31:05', 138, 'active', NULL, '', ''),
(6, 'deftrii', 'deftricoca1@gmail.com', '$2y$10$VI1JLUurWx8vRn9wWkFAk.sd0E2P4E6evTYzFHu4ACOpL.Z6TWaXu', 'user', NULL, NULL, 'default.png', 100, NULL, NULL, NULL, NULL, 1, NULL, NULL, '2025-10-25 19:30:19', 70, 'active', '740705916a15469c0152d76b9c3f2c8626f004d2', NULL, NULL),
(7, 'deftriii', 'deftrimail@gmail.com', '$2y$10$QV0WMINZDd0jMIJPlpr0PeTtOivFY8Vfs.kyjfDzJRJJOpagNrwuK', 'user', NULL, NULL, 'default.png', 20, NULL, NULL, NULL, NULL, 0, NULL, NULL, '2025-10-26 17:55:29', 0, 'pending', '8d16874ddeea5b8d279d6d0f0bd359e4f7dafe1c', NULL, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `user_payments`
--

CREATE TABLE `user_payments` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `invoice_id` varchar(100) NOT NULL,
  `package_name` varchar(100) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `limit_added` int(11) NOT NULL COMMENT 'Gunakan -1 untuk unlimited',
  `status` enum('pending','completed','failed','cancelled') NOT NULL DEFAULT 'pending',
  `payment_account_id` int(10) UNSIGNED NOT NULL,
  `customer_name` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `user_payments`
--

INSERT INTO `user_payments` (`id`, `user_id`, `invoice_id`, `package_name`, `amount`, `limit_added`, `status`, `payment_account_id`, `customer_name`, `created_at`, `updated_at`) VALUES
(4, 3, 'INV-68FE337D4D435-3', 'Paket Standar', 80000.00, 500, 'completed', 1, 'deftri', '2025-10-26 21:43:09', '2025-10-26 22:54:34'),
(11, 6, 'INV-68FE45A093263-6', 'Paket Hemat', 1.00, 100, 'completed', 1, 'deftri', '2025-10-26 23:00:32', '2025-10-26 17:00:42'),
(12, 6, 'INV-68FE62BA6A51E-6', 'Paket Pro', 180000.00, 1000, 'pending', 2, 'deftri', '2025-10-27 01:04:42', '2025-10-27 01:04:42');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `limit_packages`
--
ALTER TABLE `limit_packages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indeks untuk tabel `payment_accounts`
--
ALTER TABLE `payment_accounts`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `post`
--
ALTER TABLE `post`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status_expired` (`status`,`tanggal_expired`),
  ADD KEY `idx_jenis_post` (`jenis_post`);

--
-- Indeks untuk tabel `tools`
--
ALTER TABLE `tools`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_id` (`invoice_id`),
  ADD KEY `idx_user_status` (`user_id`,`status`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indeks untuk tabel `user_payments`
--
ALTER TABLE `user_payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_id` (`invoice_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `payment_account_id` (`payment_account_id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `limit_packages`
--
ALTER TABLE `limit_packages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `payment_accounts`
--
ALTER TABLE `payment_accounts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `post`
--
ALTER TABLE `post`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Kunci utama unik untuk setiap postingan', AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT untuk tabel `tools`
--
ALTER TABLE `tools`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `user_payments`
--
ALTER TABLE `user_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `user_payments`
--
ALTER TABLE `user_payments`
  ADD CONSTRAINT `user_payments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_payments_ibfk_2` FOREIGN KEY (`payment_account_id`) REFERENCES `payment_accounts` (`id`) ON DELETE NO ACTION;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
