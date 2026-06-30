<?php
// Script Seeder Data untuk Kafe Daun Teduh
require_once __DIR__ . '/../includes/config.php';

echo "=== MEMULAI SEEDING DATA ===\n";

// 1. Matikan trigger sementara agar stok tidak minus & log tidak penuh dengan duplikasi
mysqli_query($conn, "DROP TRIGGER IF EXISTS trg_kurangi_stok");
echo "-> Trigger stok dinonaktifkan sementara.\n";

// 2. Kosongkan data transaksi & detail & log lama agar bersih
mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 0");
mysqli_query($conn, "TRUNCATE detail_transaksi");
mysqli_query($conn, "TRUNCATE transaksi");
mysqli_query($conn, "TRUNCATE stok_log");
// Reset pelanggan tertentu untuk seeding terkontrol
mysqli_query($conn, "DELETE FROM pelanggan WHERE id_pelanggan > 3");
mysqli_query($conn, "UPDATE pelanggan SET poin_loyalty = 0 WHERE id_pelanggan <= 3");
mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 1");
echo "-> Data transaksi & log lama dibersihkan.\n";

// 3. Tambahkan pelanggan baru (total 10 pelanggan untuk demo CRM)
$pelanggan_list = [
    [4, 'Andi Wijaya', 'Depok', '081211112222', 'andi@gmail.com'],
    [5, 'Dewi Lestari', 'Sawangan, Depok', '081233334444', 'dewi@gmail.com'],
    [6, 'Farhan Hakim', 'Cinere, Depok', '081255556666', 'farhan@gmail.com'],
    [7, 'Indah Permata', 'Jakarta Selatan', '081277778888', 'indah@gmail.com'],
    [8, 'Joko Widodo', 'Solo', '081299990000', 'joko@gmail.com'],
    [9, 'Larasati', 'Bogor', '081311119999', 'laras@gmail.com'],
    [10, 'Rendi Pratama', 'Depok', '081322228888', 'rendi@gmail.com']
];

foreach ($pelanggan_list as $p) {
    $stmt = $conn->prepare("INSERT INTO pelanggan (id_pelanggan, nama_pelanggan, alamat, no_telp, email, poin_loyalty) VALUES (?, ?, ?, ?, ?, 0)");
    $stmt->bind_param("issss", $p[0], $p[1], $p[2], $p[3], $p[4]);
    $stmt->execute();
    $stmt->close();
}
echo "-> Data pelanggan tambahan ditambahkan.\n";

// Ambil produk dan harganya
$produk_query = mysqli_query($conn, "SELECT * FROM produk");
$produk_list = [];
while ($row = mysqli_fetch_assoc($produk_query)) {
    $produk_list[] = $row;
}

// 4. Generate Transaksi Mock selama 120 Hari Terakhir
$start_date = new DateTime();
$start_date->modify('-120 days');
$end_date = new DateTime();

$trx_counter = 1;

while ($start_date <= $end_date) {
    $formatted_date = $start_date->format('Y-m-d');
    $day_of_week = $start_date->format('N'); // 1 = Senin, 4 = Kamis, 7 = Minggu

    // Kafe Daun Teduh tutup hari Kamis (4)
    if ($day_of_week == 4) {
        $start_date->modify('+1 day');
        continue;
    }

    // Jumlah transaksi per hari (2 sampai 6 transaksi)
    $trx_today_count = rand(2, 6);
    
    // Tentukan hari ini
    $date_code = $start_date->format('Ymd');

    for ($i = 0; $i < $trx_today_count; $i++) {
        // Tentukan jam transaksi (09:00 - 21:00)
        $hour = rand(9, 21);
        $minute = rand(0, 59);
        $second = rand(0, 59);
        $tanggal_trx = "$formatted_date " . str_pad($hour, 2, '0', STR_PAD_LEFT) . ":" . str_pad($minute, 2, '0', STR_PAD_LEFT) . ":" . str_pad($second, 2, '0', STR_PAD_LEFT);

        // Pilih Pelanggan secara terkontrol agar segmen RFM realistis
        $id_pelanggan = null;
        $diff_days = $end_date->diff($start_date)->days;

        if ($diff_days <= 20) {
            // Dalam 20 hari terakhir, Budi Santoso (id 1) sering belanja agar jadi VIP
            // Dewi Lestari (id 5) juga belanja agar jadi VIP
            $rand_val = rand(1, 10);
            if ($rand_val <= 3) {
                $id_pelanggan = 1; // Budi Santoso
            } elseif ($rand_val <= 5) {
                $id_pelanggan = 5; // Dewi Lestari
            } elseif ($rand_val <= 8) {
                $id_pelanggan = rand(4, 10);
            } else {
                $id_pelanggan = null; // Umum
            }
        } elseif ($diff_days <= 50) {
            // Antara 21 - 50 hari lalu, Siti Aminah (id 2) belanja agar jadi Loyal
            $rand_val = rand(1, 10);
            if ($rand_val <= 3) {
                $id_pelanggan = 2; // Siti Aminah
            } elseif ($rand_val <= 6) {
                $id_pelanggan = rand(4, 10);
            } else {
                $id_pelanggan = null;
            }
        } elseif ($diff_days >= 95) {
            // Lebih dari 95 hari lalu, Rian Hidayat (id 3) belanja agar jadi Inactive (Tidak Aktif)
            $rand_val = rand(1, 10);
            if ($rand_val <= 4) {
                $id_pelanggan = 3; // Rian Hidayat
            } else {
                $id_pelanggan = rand(4, 10);
            }
        } else {
            // Rentang waktu normal, pelanggan acak
            $id_pelanggan = rand(1, 10);
            if (rand(1, 10) > 7) {
                $id_pelanggan = null; // Walk-in
            }
        }

        // Generate ID Transaksi unik
        $nomorUrut = str_pad($trx_counter, 4, '0', STR_PAD_LEFT);
        $id_transaksi = "TRX" . $date_code . $nomorUrut;
        $trx_counter++;

        // Detail transaksi (1-3 item produk berbeda)
        $item_count = rand(1, 3);
        $details = [];
        $total_kotor = 0;

        // Shuffle produk agar acak
        shuffle($produk_list);

        for ($j = 0; $j < $item_count; $j++) {
            $p = $produk_list[$j];
            $tipe = rand(1, 2) == 1 ? 'hot' : 'ice';
            
            // French Fries tidak ada tipe hot
            if ($p['id_produk'] === 'PD004') {
                $tipe = 'ice';
            }

            $harga = ($tipe === 'hot') ? $p['harga_hot'] : $p['harga_ice'];
            if ($harga === null) {
                $harga = $p['harga_ice'] ?? $p['harga_hot'] ?? 0;
            }

            $jumlah = rand(1, 2);
            $subtotal = $harga * $jumlah;

            $details[] = [
                'id_produk' => $p['id_produk'],
                'tipe' => $tipe,
                'jumlah' => $jumlah,
                'harga' => $harga,
                'subtotal' => $subtotal
            ];
            $total_kotor += $subtotal;
        }

        // Tentukan diskon
        $diskon = 0;
        if ($id_pelanggan !== null && rand(1, 10) > 5) {
            // Pelanggan terdaftar kadang dapat diskon kelipatan Rp 5.000
            $diskon = rand(1, 3) * 5000;
        }

        $grand_total = max(0, $total_kotor - $diskon);
        $metode_bayar = ['cash', 'qris', 'transfer', 'debit'][rand(0, 3)];
        
        $dibayar = ceil($grand_total / 10000) * 10000;
        if ($metode_bayar !== 'cash') {
            $dibayar = $grand_total; // Pembayaran non-cash pas
        }
        $kembalian = $dibayar - $grand_total;

        // Kasir acak (id_kasir 1)
        $id_kasir = 1; 

        // Insert Transaksi Utama
        $stmt_trx = $conn->prepare("INSERT INTO transaksi (id_transaksi, id_pelanggan, id_kasir, tanggal, total, diskon, grand_total, metode_bayar, dibayar, kembalian, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'berhasil')");
        $stmt_trx->bind_param("siisdddsdd", 
            $id_transaksi,
            $id_pelanggan,
            $id_kasir,
            $tanggal_trx,
            $total_kotor,
            $diskon,
            $grand_total,
            $metode_bayar,
            $dibayar,
            $kembalian
        );
        $stmt_trx->execute();
        $stmt_trx->close();

        // Insert Detail Transaksi & update poin loyalty
        foreach ($details as $d) {
            $stmt_d = $conn->prepare("INSERT INTO detail_transaksi (id_transaksi, id_produk, tipe, jumlah, harga, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt_d->bind_param("sssiid", 
                $id_transaksi,
                $d['id_produk'],
                $d['tipe'],
                $d['jumlah'],
                $d['harga'],
                $d['subtotal']
            );
            $stmt_d->execute();
            $stmt_d->close();
        }

        // Tambahkan poin loyalitas jika member
        if ($id_pelanggan !== null) {
            $poin_tambahan = floor($grand_total / 10000);
            if ($poin_tambahan > 0) {
                mysqli_query($conn, "UPDATE pelanggan SET poin_loyalty = poin_loyalty + $poin_tambahan WHERE id_pelanggan = $id_pelanggan");
            }
        }
    }

    $start_date->modify('+1 day');
}

echo "-> Berhasil men-seed " . ($trx_counter - 1) . " transaksi selama 120 hari terakhir.\n";

// 5. Kembalikan stok bahan ke posisi aman dan tambahkan log masuk stok agar seimbang
$restock_list = [
    ['BHN001', 5000, 'gram', 150000],
    ['BHN002', 15000, 'ml', 18000],
    ['BHN003', 4000, 'ml', 25000],
    ['BHN004', 2000, 'gram', 120000]
];

foreach ($restock_list as $r) {
    mysqli_query($conn, "UPDATE bahan SET stok = {$r[1]}, tanggal_masuk = CURDATE() WHERE id_bahan = '{$r[0]}'");
    mysqli_query($conn, "INSERT INTO stok_log (id_bahan, id_transaksi, jenis, jumlah, keterangan) VALUES ('{$r[0]}', NULL, 'masuk', {$r[1]}, 'Initial Seeder Restock')");
}
echo "-> Stok bahan baku diatur kembali ke tingkat aman.\n";

// 6. Buat kembali trigger stok otomatis
$trigger_sql = "
CREATE TRIGGER trg_kurangi_stok
AFTER INSERT ON detail_transaksi
FOR EACH ROW
BEGIN
    UPDATE bahan b
    JOIN resep r ON b.id_bahan = r.id_bahan
    SET b.stok = b.stok - (r.jumlah_dibutuhkan * NEW.jumlah)
    WHERE r.id_produk = NEW.id_produk AND r.tipe = NEW.tipe;
    
    INSERT INTO stok_log (id_bahan, id_transaksi, jenis, jumlah, keterangan)
    SELECT r.id_bahan, NEW.id_transaksi, 'keluar', (r.jumlah_dibutuhkan * NEW.jumlah), CONCAT('Terjual via transaksi ', NEW.id_transaksi)
    FROM resep r
    WHERE r.id_produk = NEW.id_produk AND r.tipe = NEW.tipe;
END
";
mysqli_query($conn, $trigger_sql);
echo "-> Trigger stok otomatis diaktifkan kembali.\n";

echo "=== SEEDING SELESAI DENGAN SUKSES ===\n";
?>
