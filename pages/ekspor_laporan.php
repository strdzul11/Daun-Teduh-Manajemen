<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/user_functions.php';
require_once '../includes/access_control.php';

// Cek login dan akses
requireLogin();
checkAccess('laporan');

$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');
$laporan = isset($_GET['laporan']) ? $_GET['laporan'] : 'transaksi';

// Set header unduhan CSV
$filename = "Laporan_" . ucfirst($laporan) . "_" . $tanggal_awal . "_s.d._" . $tanggal_akhir . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Buka output stream PHP untuk menulis data CSV
$output = fopen('php://output', 'w');

// Tambahkan BOM UTF-8 agar karakter spesial/simbol mata uang terbaca benar di Excel
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

if ($laporan === 'transaksi') {
    // 1. Ekspor Laporan Transaksi
    fputcsv($output, ['ID Transaksi', 'Tanggal Transaksi', 'Total Kotor (Rp)', 'Diskon (Rp)', 'Grand Total (Rp)', 'Metode Pembayaran', 'Dibayar (Rp)', 'Kembalian (Rp)'], ';');
    
    $query = mysqli_query($conn, "
        SELECT * FROM transaksi 
        WHERE DATE(tanggal) BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
        ORDER BY tanggal DESC
    ");
    
    while ($row = mysqli_fetch_assoc($query)) {
        fputcsv($output, [
            $row['id_transaksi'],
            $row['tanggal'],
            $row['total'],
            $row['diskon'],
            $row['grand_total'],
            strtoupper($row['metode_bayar']),
            $row['dibayar'],
            $row['kembalian']
        ], ';');
    }
} elseif ($laporan === 'penjualan_detail') {
    // 2. Ekspor Laporan Detail Transaksi
    fputcsv($output, ['ID Transaksi', 'Tanggal Transaksi', 'Nama Produk', 'Jumlah', 'Harga Satuan (Rp)', 'Subtotal (Rp)'], ';');
    
    $query = mysqli_query($conn, "
        SELECT t.id_transaksi, t.tanggal, p.nama_produk, dt.jumlah, dt.harga, dt.subtotal
        FROM transaksi t
        JOIN detail_transaksi dt ON t.id_transaksi = dt.id_transaksi
        JOIN produk p ON dt.id_produk = p.id_produk
        WHERE DATE(t.tanggal) BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
        ORDER BY t.tanggal DESC
    ");
    
    while ($row = mysqli_fetch_assoc($query)) {
        fputcsv($output, [
            $row['id_transaksi'],
            $row['tanggal'],
            $row['nama_produk'],
            $row['jumlah'],
            $row['harga'],
            $row['subtotal']
        ], ';');
    }
} elseif ($laporan === 'penjualan_produk') {
    // 3. Ekspor Laporan Penjualan per Produk
    fputcsv($output, ['Nama Produk', 'Total Terjual', 'Total Pendapatan (Rp)'], ';');
    
    $query = mysqli_query($conn, "
        SELECT p.nama_produk, SUM(dt.jumlah) AS total_terjual, SUM(dt.subtotal) AS total_pendapatan
        FROM detail_transaksi dt
        JOIN produk p ON dt.id_produk = p.id_produk
        JOIN transaksi t ON dt.id_transaksi = t.id_transaksi
        WHERE DATE(t.tanggal) BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
        GROUP BY p.id_produk
        ORDER BY total_terjual DESC
    ");
    
    while ($row = mysqli_fetch_assoc($query)) {
        fputcsv($output, [
            $row['nama_produk'],
            $row['total_terjual'],
            $row['total_pendapatan']
        ], ';');
    }
}

fclose($output);
exit;
