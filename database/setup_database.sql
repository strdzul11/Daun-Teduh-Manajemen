-- Script Setup Database untuk Sistem Inventori Kafe (DaunTeduhWeb Hybrid)
-- Buat database jika belum ada
CREATE DATABASE IF NOT EXISTS `inventori_kafe` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `inventori_kafe`;

-- Hapus tabel jika sudah ada (sesuaikan urutan constraint)
DROP TABLE IF EXISTS `pengaturan`;
DROP TABLE IF EXISTS `stok_log`;
DROP TABLE IF EXISTS `bahan_keluar`;
DROP TABLE IF EXISTS `bahan_masuk`;
DROP TABLE IF EXISTS `resep`;
DROP TABLE IF EXISTS `detail_transaksi`;
DROP TABLE IF EXISTS `transaksi`;
DROP TABLE IF EXISTS `kasir`;
DROP TABLE IF EXISTS `pelanggan`;
DROP TABLE IF EXISTS `kategori`;
DROP TABLE IF EXISTS `produk`;
DROP TABLE IF EXISTS `bahan`;
DROP TABLE IF EXISTS `users`;

-- 1. Buat tabel users (Sesuai rancangan PDF, dengan tambahan kolom profil)
CREATE TABLE `users` (
    `id_user` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'kasir', 'manajer') NOT NULL DEFAULT 'kasir',
    `nama_lengkap` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100),
    `no_telp` VARCHAR(15),
    `is_active` TINYINT(1) DEFAULT 1,
    `last_login` DATETIME NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Buat tabel kasir (Menghubungkan user dengan profile kasir fisik)
CREATE TABLE `kasir` (
    `id_kasir` INT AUTO_INCREMENT PRIMARY KEY,
    `id_user` INT NOT NULL UNIQUE,
    `nama_kasir` VARCHAR(100) NOT NULL,
    `alamat` TEXT NULL,
    `no_telp` VARCHAR(15) NULL,
    FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Buat tabel pelanggan (CRM & Poin Loyalty)
CREATE TABLE `pelanggan` (
    `id_pelanggan` INT AUTO_INCREMENT PRIMARY KEY,
    `nama_pelanggan` VARCHAR(100) NOT NULL,
    `alamat` TEXT NULL,
    `no_telp` VARCHAR(15) NULL,
    `email` VARCHAR(100) NULL,
    `poin_loyalty` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Buat tabel kategori
CREATE TABLE `kategori` (
  `id_kategori` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_kategori` VARCHAR(100) NOT NULL,
  `deskripsi` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Buat tabel produk (Menu Minuman/Makanan dengan pilihan Hot/Ice)
CREATE TABLE `produk` (
    `id_produk` VARCHAR(10) PRIMARY KEY,
    `nama_produk` VARCHAR(100) NOT NULL,
    `kategori` VARCHAR(100) NOT NULL,
    `harga_hot` INT NULL,
    `harga_ice` INT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Buat tabel bahan (Stok bahan baku)
CREATE TABLE `bahan` (
    `id_bahan` VARCHAR(10) PRIMARY KEY,
    `nama_bahan` VARCHAR(100) NOT NULL,
    `stok` INT NOT NULL DEFAULT 0,
    `satuan` VARCHAR(20) NOT NULL,
    `harga` INT NOT NULL,
    `tanggal_masuk` DATE NOT NULL,
    `tanggal_expired` DATE NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Buat tabel resep (Menghubungkan produk dengan bahan baku yang dibutuhkan)
CREATE TABLE `resep` (
    `id_resep` INT AUTO_INCREMENT PRIMARY KEY,
    `id_produk` VARCHAR(10) NOT NULL,
    `tipe` ENUM('hot', 'ice') NOT NULL,
    `id_bahan` VARCHAR(10) NOT NULL,
    `jumlah_dibutuhkan` INT NOT NULL, -- dalam satuan bahan baku (misal gram, ml)
    FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`) ON DELETE CASCADE,
    FOREIGN KEY (`id_bahan`) REFERENCES `bahan` (`id_bahan`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Buat tabel transaksi (Mendukung Multi-Item, CRM, Diskon, Metode Pembayaran)
CREATE TABLE `transaksi` (
    `id_transaksi` VARCHAR(20) PRIMARY KEY,
    `id_pelanggan` INT NULL,
    `id_kasir` INT NULL,
    `tanggal` DATETIME NOT NULL,
    `total` DECIMAL(12,2) NOT NULL DEFAULT 0, -- Total kotor sebelum diskon
    `diskon` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `grand_total` DECIMAL(12,2) NOT NULL DEFAULT 0, -- Total bersih setelah diskon
    `metode_bayar` ENUM('cash','qris','transfer','debit','kredit') DEFAULT 'cash',
    `dibayar` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `kembalian` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `status` ENUM('berhasil','gagal','pending') DEFAULT 'pending',
    `keterangan` TEXT NULL,
    FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`) ON DELETE SET NULL,
    FOREIGN KEY (`id_kasir`) REFERENCES `kasir` (`id_kasir`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. Buat tabel detail_transaksi (Item per Transaksi)
CREATE TABLE `detail_transaksi` (
    `id_detail` INT AUTO_INCREMENT PRIMARY KEY,
    `id_transaksi` VARCHAR(20) NOT NULL,
    `id_produk` VARCHAR(10) NOT NULL,
    `tipe` ENUM('hot', 'ice') NOT NULL,
    `jumlah` INT NOT NULL DEFAULT 1,
    `harga` INT NOT NULL,
    `subtotal` DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON DELETE CASCADE,
    FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 10. Buat tabel stok_log (Riwayat Perubahan Stok)
CREATE TABLE `stok_log` (
    `id_log` INT AUTO_INCREMENT PRIMARY KEY,
    `id_bahan` VARCHAR(10) NOT NULL,
    `id_transaksi` VARCHAR(20) NULL,
    `jenis` ENUM('masuk', 'keluar') NOT NULL,
    `jumlah` INT NOT NULL,
    `keterangan` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`id_bahan`) REFERENCES `bahan` (`id_bahan`) ON DELETE CASCADE,
    FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 11. Tabel bahan_masuk & bahan_keluar (Untuk backward-compatibility script lama)
CREATE TABLE `bahan_masuk` (
    `id_masuk` INT AUTO_INCREMENT PRIMARY KEY,
    `id_bahan` VARCHAR(10) NOT NULL,
    `jumlah_masuk` INT NOT NULL,
    `tanggal_masuk` DATETIME NOT NULL,
    `user_id` INT NULL,
    FOREIGN KEY (`id_bahan`) REFERENCES `bahan` (`id_bahan`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `bahan_keluar` (
    `id_keluar` INT AUTO_INCREMENT PRIMARY KEY,
    `id_bahan` VARCHAR(10) NOT NULL,
    `jumlah` INT NOT NULL,
    `tanggal_keluar` DATETIME NOT NULL,
    `user_id` INT NULL,
    FOREIGN KEY (`id_bahan`) REFERENCES `bahan` (`id_bahan`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 12. Tabel pengaturan (Modul Pengaturan Baru)
CREATE TABLE `pengaturan` (
    `kunci` VARCHAR(50) PRIMARY KEY,
    `nilai` TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =======================================================
-- SEED DATA DEPAN
-- =======================================================

-- Seed users dengan role sesuai PDF
-- Password default: admin123 (untuk admin), staff123 (untuk kasir & manajer)
INSERT INTO `users` (`id_user`, `username`, `password_hash`, `role`, `nama_lengkap`, `email`) VALUES 
(1, 'admin', '$2y$12$AzJ/oDFDAqjx7zlJmatfX.aK7HI2Hjv7giCBxeEgkZRSxo9sjgEsC', 'admin', 'Administrator', 'admin@kafe.com'),
(2, 'kasir1', '$2y$12$jMnKdQxDMAmxO.dTUMbpN.J7/qsmnUV2uHr0zsh.sNMZfrCp5.9G.', 'kasir', 'Kasir Satu', 'kasir1@kafe.com'),
(3, 'manajer1', '$2y$12$jMnKdQxDMAmxO.dTUMbpN.J7/qsmnUV2uHr0zsh.sNMZfrCp5.9G.', 'manajer', 'Manajer Satu', 'manajer1@kafe.com');

-- Seed pengaturan default
INSERT INTO `pengaturan` (`kunci`, `nilai`) VALUES
('nama_kafe', 'Kafe Daun Teduh'),
('alamat_kafe', 'Jl. Duren Seribu No. 45, Sawangan, Depok, Jawa Barat'),
('telp_kafe', '(021) 123-456'),
('pesan_footer', 'TERIMA KASIH');

-- Seed kasir terkait user kasir
INSERT INTO `kasir` (`id_kasir`, `id_user`, `nama_kasir`, `no_telp`) VALUES
(1, 1, 'Administrator', '08111111111'),
(2, 2, 'Kasir Satu', '08123456789');

-- Seed kategori default
INSERT INTO `kategori` (`nama_kategori`, `deskripsi`) VALUES
('Kopi', 'Semua olahan kopi signature dan klasik'),
('Teh', 'Olahan teh herbal dan teh premium'),
('Minuman', 'Minuman non-kopi segar'),
('Makanan', 'Makanan berat utama'),
('Snack', 'Camilan pendamping kopi');

-- Seed produk default
INSERT INTO `produk` (`id_produk`, `nama_produk`, `kategori`, `harga_hot`, `harga_ice`) VALUES
('PD001', 'Kopi Susu Gula Aren', 'Kopi', 18000, 20000),
('PD002', 'Americano', 'Kopi', 15000, 17000),
('PD003', 'Matcha Latte', 'Minuman', 20000, 22000),
('PD004', 'French Fries', 'Snack', NULL, 15000);

-- Seed bahan baku default
INSERT INTO `bahan` (`id_bahan`, `nama_bahan`, `stok`, `satuan`, `harga`, `tanggal_masuk`, `tanggal_expired`) VALUES
('BHN001', 'Espresso Blend (Kopi)', 1000, 'gram', 150000, '2026-06-30', '2026-12-30'),
('BHN002', 'Susu UHT Plain', 5000, 'ml', 18000, '2026-06-30', '2026-08-30'),
('BHN003', 'Sirup Gula Aren', 1000, 'ml', 25000, '2026-06-30', '2027-06-30'),
('BHN004', 'Bubuk Matcha Premium', 500, 'gram', 120000, '2026-06-30', '2027-06-30');

-- Seed resep (komposisi menu)
-- Kopi Susu Aren Hot membutuhkan: 15g Kopi, 150ml Susu, 20ml Gula Aren
INSERT INTO `resep` (`id_produk`, `tipe`, `id_bahan`, `jumlah_dibutuhkan`) VALUES
('PD001', 'hot', 'BHN001', 15),
('PD001', 'hot', 'BHN002', 150),
('PD001', 'hot', 'BHN003', 20),
-- Kopi Susu Aren Ice membutuhkan: 15g Kopi, 180ml Susu, 25ml Gula Aren
('PD001', 'ice', 'BHN001', 15),
('PD001', 'ice', 'BHN002', 180),
('PD001', 'ice', 'BHN003', 25),
-- Americano Hot & Ice membutuhkan: 15g Kopi
('PD002', 'hot', 'BHN001', 15),
('PD002', 'ice', 'BHN001', 15),
-- Matcha Latte Hot: 10g Matcha, 150ml Susu
('PD003', 'hot', 'BHN004', 10),
('PD003', 'hot', 'BHN002', 150),
-- Matcha Latte Ice: 10g Matcha, 180ml Susu
('PD003', 'ice', 'BHN004', 10),
('PD003', 'ice', 'BHN002', 180);

-- Seed pelanggan awal (CRM)
INSERT INTO `pelanggan` (`nama_pelanggan`, `alamat`, `no_telp`, `email`, `poin_loyalty`) VALUES
('Budi Santoso', 'Pamulang, Tangerang Selatan', '081299998888', 'budi@gmail.com', 120),
('Siti Aminah', 'Ciputat, Tangerang Selatan', '081377776666', 'siti@yahoo.com', 45),
('Rian Hidayat', 'Serpong, Tangerang Selatan', '087855554444', 'rian@gmail.com', 10);

-- =======================================================
-- TRIGGER DATABASE
-- =======================================================

-- Trigger untuk pengurangan stok bahan baku otomatis saat transaksi disimpan
DELIMITER $$
CREATE TRIGGER trg_kurangi_stok
AFTER INSERT ON detail_transaksi
FOR EACH ROW
BEGIN
    -- Kurangi stok bahan baku berdasarkan resep
    UPDATE bahan b
    JOIN resep r ON b.id_bahan = r.id_bahan
    SET b.stok = b.stok - (r.jumlah_dibutuhkan * NEW.jumlah)
    WHERE r.id_produk = NEW.id_produk AND r.tipe = NEW.tipe;
    
    -- Catat ke stok_log untuk setiap bahan yang terpotong
    INSERT INTO stok_log (id_bahan, id_transaksi, jenis, jumlah, keterangan)
    SELECT r.id_bahan, NEW.id_transaksi, 'keluar', (r.jumlah_dibutuhkan * NEW.jumlah), CONCAT('Terjual via transaksi ', NEW.id_transaksi)
    FROM resep r
    WHERE r.id_produk = NEW.id_produk AND r.tipe = NEW.tipe;
END$$
DELIMITER ;

