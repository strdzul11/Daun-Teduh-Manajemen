<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/user_functions.php';
require_once '../includes/access_control.php';

// Cek login dan akses
requireLogin();
checkAccess('dashboard');

// Set header untuk JSON
header('Content-Type: application/json');

try {
    // Ambil data user
    $user_id = $_SESSION['user_id'];
    $user_data = getUserById($conn, $user_id);

    // Ambil parameter period
    $period = $_GET['period'] ?? 'today';

    // Set tanggal berdasarkan period
    switch ($period) {
        case 'today':
            $start_date = date('Y-m-d');
            $end_date = date('Y-m-d');
            break;
        case 'week':
            // Get the current date
            $current_date = date('Y-m-d');
            $start_date = $current_date;
            $days_to_subtract = 0;
            $days_counted = 0;
            
            // Count back 6 working days (excluding Thursdays)
            while ($days_counted < 6) {
                $check_date = date('Y-m-d', strtotime($current_date . " -$days_to_subtract days"));
                // If it's not Thursday (4), count it
                if (date('N', strtotime($check_date)) != 4) {
                    $days_counted++;
                }
                $days_to_subtract++;
            }
            
            $start_date = date('Y-m-d', strtotime($current_date . " -$days_to_subtract days"));
            $end_date = $current_date;
            break;
        case 'month':
            $start_date = date('Y-m-01');
            $end_date = date('Y-m-t');
            break;
        default:
            $start_date = date('Y-m-d');
            $end_date = date('Y-m-d');
    }

    // Debug: Check if there are any transactions in the date range
    $debug_query = mysqli_query($conn, "
        SELECT COUNT(*) as total, MIN(tanggal) as earliest, MAX(tanggal) as latest
        FROM transaksi
        WHERE tanggal BETWEEN '$start_date 00:00:00' AND '$end_date 23:59:59'
    ");
    $debug_data = mysqli_fetch_assoc($debug_query);
    error_log("Debug - Period: $period, Start: $start_date, End: $end_date");
    error_log("Debug - Total transactions: " . $debug_data['total']);
    error_log("Debug - Date range: " . $debug_data['earliest'] . " to " . $debug_data['latest']);

    // Data untuk grafik penjualan
    $grafik_query = mysqli_query($conn, "
        SELECT DATE(tanggal) as tanggal, COUNT(*) as jumlah, SUM(total) as pendapatan
        FROM transaksi
        WHERE tanggal BETWEEN '$start_date 00:00:00' AND '$end_date 23:59:59'
        GROUP BY DATE(tanggal)
        ORDER BY tanggal ASC
    ");
    if (!$grafik_query) {
        throw new Exception("Error in grafik query: " . mysqli_error($conn));
    }

    // Debug: Check the results of the grafik query
    $debug_grafik = [];
    while ($row = mysqli_fetch_assoc($grafik_query)) {
        $debug_grafik[] = $row;
    }
    error_log("Debug - Grafik data: " . print_r($debug_grafik, true));
    mysqli_data_seek($grafik_query, 0); // Reset the pointer for later use

    // Data untuk grafik produk terlaris
    $produk_terlaris_query = mysqli_query($conn, "
        SELECT p.nama_produk, SUM(dt.jumlah) as total_terjual
        FROM detail_transaksi dt
        JOIN produk p ON dt.id_produk = p.id_produk
        JOIN transaksi t ON dt.id_transaksi = t.id_transaksi
        WHERE t.tanggal BETWEEN '$start_date 00:00:00' AND '$end_date 23:59:59'
        GROUP BY p.id_produk, p.nama_produk
        ORDER BY total_terjual DESC
        LIMIT 5
    ");
    if (!$produk_terlaris_query) {
        throw new Exception("Error in produk terlaris query: " . mysqli_error($conn));
    }

    // Data untuk grafik penjualan per kategori
    $kategori_penjualan_query = mysqli_query($conn, "
        SELECT p.kategori, SUM(dt.jumlah) as total_terjual
        FROM detail_transaksi dt
        JOIN produk p ON dt.id_produk = p.id_produk
        JOIN transaksi t ON dt.id_transaksi = t.id_transaksi
        WHERE t.tanggal BETWEEN '$start_date 00:00:00' AND '$end_date 23:59:59'
        GROUP BY p.kategori
        ORDER BY total_terjual DESC
    ");
    if (!$kategori_penjualan_query) {
        throw new Exception("Error in kategori penjualan query: " . mysqli_error($conn));
    }

    // Data untuk grafik pendapatan
    $pendapatan_query = mysqli_query($conn, "
        SELECT DATE(tanggal) as tanggal, SUM(total) as pendapatan
        FROM transaksi
        WHERE tanggal BETWEEN '$start_date 00:00:00' AND '$end_date 23:59:59'
        GROUP BY DATE(tanggal)
        ORDER BY tanggal ASC
    ");
    if (!$pendapatan_query) {
        throw new Exception("Error in pendapatan query: " . mysqli_error($conn));
    }

    // Data untuk grafik hot vs ice
    $hot_ice_query = mysqli_query($conn, "
        SELECT 
            CASE 
                WHEN dt.harga = p.harga_hot THEN 'Hot'
                WHEN dt.harga = p.harga_ice THEN 'Ice'
                ELSE 'Unknown'
            END as jenis,
            SUM(dt.jumlah) as total_terjual
        FROM detail_transaksi dt
        JOIN produk p ON dt.id_produk = p.id_produk
        JOIN transaksi t ON dt.id_transaksi = t.id_transaksi
        WHERE t.tanggal BETWEEN '$start_date 00:00:00' AND '$end_date 23:59:59'
        AND (dt.harga = p.harga_hot OR dt.harga = p.harga_ice)
        GROUP BY 
            CASE 
                WHEN dt.harga = p.harga_hot THEN 'Hot'
                WHEN dt.harga = p.harga_ice THEN 'Ice'
                ELSE 'Unknown'
            END
    ");
    if (!$hot_ice_query) {
        throw new Exception("Error in hot vs ice query: " . mysqli_error($conn));
    }

    // Data untuk cards
    $total_produk_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM produk");
    if (!$total_produk_query) {
        throw new Exception("Error in total produk query: " . mysqli_error($conn));
    }

    $stok_menipis_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM bahan WHERE stok < 5");
    if (!$stok_menipis_query) {
        throw new Exception("Error in stok menipis query: " . mysqli_error($conn));
    }

    $transaksi_hari_ini_query = mysqli_query($conn, "
        SELECT COUNT(*) as total 
        FROM transaksi 
        WHERE tanggal BETWEEN '$start_date 00:00:00' AND '$end_date 23:59:59'
    ");
    if (!$transaksi_hari_ini_query) {
        throw new Exception("Error in transaksi hari ini query: " . mysqli_error($conn));
    }

    // Debug: Check the transaction count
    $debug_transaksi = mysqli_fetch_assoc($transaksi_hari_ini_query);
    error_log("Debug - Transaction count: " . print_r($debug_transaksi, true));
    mysqli_data_seek($transaksi_hari_ini_query, 0); // Reset the pointer for later use

    $produk_terlaris_query_card = mysqli_query($conn, "
        SELECT p.nama_produk, SUM(dt.jumlah) as total_penjualan 
        FROM detail_transaksi dt 
        JOIN produk p ON dt.id_produk = p.id_produk 
        JOIN transaksi t ON dt.id_transaksi = t.id_transaksi
        WHERE t.tanggal BETWEEN '$start_date 00:00:00' AND '$end_date 23:59:59'
        GROUP BY p.id_produk, p.nama_produk 
        ORDER BY total_penjualan DESC 
        LIMIT 1
    ");
    if (!$produk_terlaris_query_card) {
        throw new Exception("Error in produk terlaris card query: " . mysqli_error($conn));
    }

    $pendapatan_hari_ini_query = mysqli_query($conn, "
        SELECT SUM(dt.jumlah * dt.harga) as total 
        FROM detail_transaksi dt 
        JOIN transaksi t ON dt.id_transaksi = t.id_transaksi 
        WHERE t.tanggal BETWEEN '$start_date 00:00:00' AND '$end_date 23:59:59'
    ");
    if (!$pendapatan_hari_ini_query) {
        throw new Exception("Error in pendapatan hari ini query: " . mysqli_error($conn));
    }

    $rata_rata_transaksi_query = mysqli_query($conn, "
        SELECT AVG(subquery.total) as rata_rata 
        FROM (
            SELECT SUM(dt.jumlah * dt.harga) as total 
            FROM detail_transaksi dt 
            JOIN transaksi t ON dt.id_transaksi = t.id_transaksi 
            WHERE t.tanggal BETWEEN '$start_date 00:00:00' AND '$end_date 23:59:59'
            GROUP BY t.id_transaksi
        ) as subquery
    ");
    if (!$rata_rata_transaksi_query) {
        throw new Exception("Error in rata-rata transaksi query: " . mysqli_error($conn));
    }

    // Siapkan data untuk response
    $response = [
        'labels' => [],
        'data' => [],
        'labels_produk' => [],
        'data_produk' => [],
        'labels_kategori' => [],
        'data_kategori' => [],
        'labels_pendapatan' => [],
        'data_pendapatan' => [],
        'labels_hot_ice' => [],
        'data_hot_ice' => [],
        'total_produk' => mysqli_fetch_assoc($total_produk_query)['total'],
        'stok_menipis' => mysqli_fetch_assoc($stok_menipis_query)['total'],
        'transaksi_hari_ini' => $debug_transaksi['total'],
        'produk_terlaris' => mysqli_fetch_assoc($produk_terlaris_query_card)['nama_produk'] ?? '-',
        'pendapatan_hari_ini' => ($user_data['role'] === 'admin') ? (mysqli_fetch_assoc($pendapatan_hari_ini_query)['total'] ?? 0) : '-',
        'rata_rata_transaksi' => ($user_data['role'] === 'admin') ? (mysqli_fetch_assoc($rata_rata_transaksi_query)['rata_rata'] ?? 0) : '-'
    ];

    // Isi data grafik
    while ($row = mysqli_fetch_assoc($grafik_query)) {
        $response['labels'][] = date('d M', strtotime($row['tanggal']));
        $response['data'][] = $row['jumlah'];
    }

    while ($row = mysqli_fetch_assoc($produk_terlaris_query)) {
        $response['labels_produk'][] = $row['nama_produk'];
        $response['data_produk'][] = $row['total_terjual'];
    }

    while ($row = mysqli_fetch_assoc($kategori_penjualan_query)) {
        $response['labels_kategori'][] = $row['kategori'];
        $response['data_kategori'][] = $row['total_terjual'];
    }

    // Isi data grafik pendapatan hanya untuk admin
    if ($user_data['role'] === 'admin') {
        while ($row = mysqli_fetch_assoc($pendapatan_query)) {
            $response['labels_pendapatan'][] = date('d M', strtotime($row['tanggal']));
            $response['data_pendapatan'][] = $row['pendapatan'];
        }
    }

    while ($row = mysqli_fetch_assoc($hot_ice_query)) {
        $response['labels_hot_ice'][] = $row['jenis'];
        $response['data_hot_ice'][] = $row['total_terjual'];
    }

    // Jika tidak ada data, berikan nilai default
    if (empty($response['labels'])) {
        $response['labels'] = ['Tidak ada data'];
        $response['data'] = [0];
    }

    if (empty($response['labels_produk'])) {
        $response['labels_produk'] = ['Tidak ada data'];
        $response['data_produk'] = [0];
    }

    if (empty($response['labels_kategori'])) {
        $response['labels_kategori'] = ['Tidak ada data'];
        $response['data_kategori'] = [0];
    }

    if (empty($response['labels_pendapatan'])) {
        $response['labels_pendapatan'] = ['Tidak ada data'];
        $response['data_pendapatan'] = [0];
    }

    if (empty($response['labels_hot_ice'])) {
        $response['labels_hot_ice'] = ['Tidak ada data'];
        $response['data_hot_ice'] = [0];
    }

    // Kirim response
    echo json_encode($response);

} catch (Exception $e) {
    // Log error
    error_log("Dashboard data error: " . $e->getMessage());
    
    // Send error response
    http_response_code(500);
    echo json_encode([
        'error' => true,
        'message' => $e->getMessage()
    ]);
} 