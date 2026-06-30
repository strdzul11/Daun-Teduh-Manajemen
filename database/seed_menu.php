<?php
// Script Seeder Menu untuk Kafe Daun Teduh
require_once __DIR__ . '/../includes/config.php';

echo "=== MEMULAI SEEDING DATA MENU & INGREDIENTS ===\n";

// Disable foreign key checks temporarily to safely insert/update
mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 0");

// 1. Seed Bahan Baku Baru (ke tabel `bahan`) jika belum ada
$ingredients = [
    ['BHN001', 'Espresso Blend', 5000, 'gram'],
    ['BHN002', 'Susu Segar', 15000, 'ml'],
    ['BHN003', 'Sirup Aren', 4000, 'ml'],
    ['BHN004', 'Matcha Powder', 2000, 'gram'],
    ['BHN005', 'Teh Melati', 3000, 'gram'],
    ['BHN006', 'Kentang Beku', 8000, 'gram'],
    ['BHN007', 'Bubuk Cokelat', 4000, 'gram'],
    ['BHN008', 'Air Mineral', 50000, 'ml'],
    ['BHN009', 'Roti Tawar', 200, 'slice'],
    ['BHN010', 'Keju Cheddar', 3000, 'gram']
];

foreach ($ingredients as $ing) {
    $stmt = $conn->prepare("INSERT INTO bahan (id_bahan, nama_bahan, stok, satuan, tanggal_masuk) VALUES (?, ?, ?, ?, CURDATE()) ON DUPLICATE KEY UPDATE nama_bahan = VALUES(nama_bahan), stok = VALUES(stok), satuan = VALUES(satuan)");
    $stmt->bind_param("ssds", $ing[0], $ing[1], $ing[2], $ing[3]);
    $stmt->execute();
    $stmt->close();
}
echo "-> Bahan baku (ingredients) berhasil di-seed.\n";

// 2. Seed Menu Produk Baru (ke tabel `produk`)
$products = [
    // Produk lama (update harga/nama jika diperlukan)
    ['PD001', 'Kopi Susu Gula Aren', 'Kopi', 18000, 20000],
    ['PD002', 'Americano', 'Kopi', 15000, 17000],
    ['PD003', 'Matcha Latte', 'Minuman', 20000, 22000],
    ['PD004', 'French Fries', 'Snack', null, 15000],
    
    // Produk baru untuk melengkapi kategori
    ['PD005', 'Espresso', 'Kopi', 12000, null],
    ['PD006', 'Cafe Latte', 'Kopi', 20000, 22000],
    ['PD007', 'Cappuccino', 'Kopi', 20000, 22000],
    ['PD008', 'Lemon Tea', 'Teh', 12000, 14000],
    ['PD009', 'Lychee Tea', 'Teh', null, 16000],
    ['PD010', 'Teh Tarik', 'Teh', 15000, 17000],
    ['PD011', 'Chocolate Latte', 'Minuman', 18000, 20000],
    ['PD012', 'Red Velvet Latte', 'Minuman', 18000, 20000],
    ['PD013', 'Nasi Goreng Daun Teduh', 'Makanan', null, 25000],
    ['PD014', 'Mie Goreng Kafe', 'Makanan', null, 18000],
    ['PD015', 'Roti Bakar Cokelat Keju', 'Snack', null, 15000],
    ['PD016', 'Cireng Rujak', 'Snack', null, 12000]
];

foreach ($products as $prod) {
    $stmt = $conn->prepare("INSERT INTO produk (id_produk, nama_produk, kategori, harga_hot, harga_ice) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE nama_produk = VALUES(nama_produk), kategori = VALUES(kategori), harga_hot = VALUES(harga_hot), harga_ice = VALUES(harga_ice)");
    $stmt->bind_param("sssdd", $prod[0], $prod[1], $prod[2], $prod[3], $prod[4]);
    $stmt->execute();
    $stmt->close();
}
echo "-> Menu produk berhasil di-seed.\n";

// 3. Seed Resep Menu (ke tabel `resep`)
// Kita hapus resep lama terlebih dahulu karena tidak berpengaruh pada data transaksi utama (detail_transaksi tidak punya foreign key ke tabel resep)
mysqli_query($conn, "TRUNCATE resep");

$recipes = [
    // PD001 Kopi Susu Aren
    ['PD001', 'hot', 'BHN001', 15],
    ['PD001', 'hot', 'BHN002', 150],
    ['PD001', 'hot', 'BHN003', 20],
    ['PD001', 'ice', 'BHN001', 15],
    ['PD001', 'ice', 'BHN002', 180],
    ['PD001', 'ice', 'BHN003', 25],
    
    // PD002 Americano
    ['PD002', 'hot', 'BHN001', 15],
    ['PD002', 'ice', 'BHN001', 15],
    
    // PD003 Matcha Latte
    ['PD003', 'hot', 'BHN004', 10],
    ['PD003', 'hot', 'BHN002', 150],
    ['PD003', 'ice', 'BHN004', 10],
    ['PD003', 'ice', 'BHN002', 180],
    
    // PD004 French Fries
    ['PD004', 'ice', 'BHN006', 150], // 150 gram kentang per porsi
    
    // PD005 Espresso
    ['PD005', 'hot', 'BHN001', 18],
    
    // PD006 Cafe Latte
    ['PD006', 'hot', 'BHN001', 15],
    ['PD006', 'hot', 'BHN002', 180],
    ['PD006', 'ice', 'BHN001', 15],
    ['PD006', 'ice', 'BHN002', 200],
    
    // PD007 Cappuccino
    ['PD007', 'hot', 'BHN001', 15],
    ['PD007', 'hot', 'BHN002', 150],
    ['PD007', 'ice', 'BHN001', 15],
    ['PD007', 'ice', 'BHN002', 180],
    
    // PD008 Lemon Tea
    ['PD008', 'hot', 'BHN005', 10],
    ['PD008', 'hot', 'BHN008', 150],
    ['PD008', 'ice', 'BHN005', 10],
    ['PD008', 'ice', 'BHN008', 180],
    
    // PD009 Lychee Tea
    ['PD009', 'ice', 'BHN005', 10],
    ['PD009', 'ice', 'BHN008', 180],
    
    // PD010 Teh Tarik
    ['PD010', 'hot', 'BHN005', 8],
    ['PD010', 'hot', 'BHN002', 80],
    ['PD010', 'hot', 'BHN008', 100],
    ['PD010', 'ice', 'BHN005', 8],
    ['PD010', 'ice', 'BHN002', 100],
    ['PD010', 'ice', 'BHN008', 120],
    
    // PD011 Chocolate Latte
    ['PD011', 'hot', 'BHN007', 20],
    ['PD011', 'hot', 'BHN002', 150],
    ['PD011', 'ice', 'BHN007', 25],
    ['PD011', 'ice', 'BHN002', 180],
    
    // PD012 Red Velvet Latte
    ['PD012', 'hot', 'BHN002', 150],
    ['PD012', 'ice', 'BHN002', 180],
    
    // PD013 Nasi Goreng Daun Teduh
    ['PD013', 'ice', 'BHN008', 50],
    
    // PD014 Mie Goreng Kafe
    ['PD014', 'ice', 'BHN008', 50],
    
    // PD015 Roti Bakar Cokelat Keju
    ['PD015', 'ice', 'BHN009', 2],
    ['PD015', 'ice', 'BHN010', 15],
    
    // PD016 Cireng Rujak
    ['PD016', 'ice', 'BHN008', 100]
];

foreach ($recipes as $rec) {
    $stmt = $conn->prepare("INSERT INTO resep (id_produk, tipe, id_bahan, jumlah_dibutuhkan) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sssd", $rec[0], $rec[1], $rec[2], $rec[3]);
    $stmt->execute();
    $stmt->close();
}
echo "-> Resep (recipes) berhasil di-seed.\n";

// Enable foreign key checks again
mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 1");

echo "=== SEEDING MENU SELESAI DENGAN SUKSES ===\n";
?>
