<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/user_functions.php';
require_once '../includes/access_control.php';

// Cek login dan akses
requireLogin();
checkAccess('dashboard');

// Ambil data user
$user_id = $_SESSION['user_id'];
$user_data = getUserById($conn, $user_id);

// Set welcome message berdasarkan waktu
$hour = date('H');
if ($hour >= 5 && $hour < 12) {
    $greeting = "Selamat Pagi";
} elseif ($hour >= 12 && $hour < 15) {
    $greeting = "Selamat Siang";
} elseif ($hour >= 15 && $hour < 19) {
    $greeting = "Selamat Sore";
} else {
    $greeting = "Selamat Malam";
}

// Total produk
$total_produk_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM produk");
$total_produk = mysqli_fetch_assoc($total_produk_query)['total'];

// Stok menipis (stok < 5)
$stok_menipis_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM bahan WHERE stok < 5");
$stok_menipis = mysqli_fetch_assoc($stok_menipis_query)['total'];

// Transaksi hari ini
$today = date('Y-m-d');
$transaksi_hari_ini_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi WHERE DATE(tanggal) = '$today'");
$transaksi_hari_ini = mysqli_fetch_assoc($transaksi_hari_ini_query)['total'];

// Pendapatan hari ini
$pendapatan_hari_ini_query = mysqli_query($conn, "SELECT SUM(grand_total) as total FROM transaksi WHERE DATE(tanggal) = '$today'");
$pendapatan_hari_ini = mysqli_fetch_assoc($pendapatan_hari_ini_query)['total'] ?? 0;

// Total bahan
$total_bahan_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM bahan");
$total_bahan = mysqli_fetch_assoc($total_bahan_query)['total'];

// Transaksi bulan ini
$bulan_ini = date('Y-m');
$transaksi_bulan_ini_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi WHERE DATE_FORMAT(tanggal, '%Y-%m') = '$bulan_ini'");
$transaksi_bulan_ini = mysqli_fetch_assoc($transaksi_bulan_ini_query)['total'];

// Data untuk card tambahan
$pendapatan_bulan_query = mysqli_query($conn, "
    SELECT SUM(dt.jumlah * dt.harga) as total 
    FROM detail_transaksi dt 
    JOIN transaksi t ON dt.id_transaksi = t.id_transaksi 
    WHERE DATE_FORMAT(t.tanggal, '%Y-%m') = '$bulan_ini'
");
$pendapatan_bulan = mysqli_fetch_assoc($pendapatan_bulan_query)['total'] ?? 0;

$produk_per_kategori_query = mysqli_query($conn, "
    SELECT kategori, COUNT(*) as jumlah
    FROM produk
    GROUP BY kategori
");

$transaksi_per_jam_query = mysqli_query($conn, "
    SELECT HOUR(tanggal) as jam, COUNT(*) as jumlah
    FROM transaksi
    WHERE DATE(tanggal) = CURDATE()
    GROUP BY HOUR(tanggal)
    ORDER BY jumlah DESC
    LIMIT 1
");
$jam_teramai = mysqli_fetch_assoc($transaksi_per_jam_query);

// Data grafik penjualan (jumlah transaksi per hari, 6 hari kerja terakhir)
$current_date = date('Y-m-d');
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

$grafik_query = mysqli_query($conn, "
    SELECT DATE(tanggal) as tanggal, COUNT(*) as jumlah, SUM(grand_total) as pendapatan
    FROM transaksi
    WHERE tanggal >= '$start_date 00:00:00' AND tanggal <= CONCAT(CURDATE(), ' 23:59:59')
    AND DAYOFWEEK(tanggal) != 5  -- Exclude Thursdays (5 in MySQL)
    GROUP BY DATE(tanggal)
    ORDER BY tanggal ASC
");

// Data grafik produk terlaris
$produk_terlaris_query = mysqli_query($conn, "
    SELECT p.nama_produk, SUM(dt.jumlah) as total_terjual
    FROM detail_transaksi dt
    JOIN produk p ON dt.id_produk = p.id_produk
    JOIN transaksi t ON dt.id_transaksi = t.id_transaksi
    WHERE t.tanggal >= '$start_date 00:00:00' AND t.tanggal <= CONCAT(CURDATE(), ' 23:59:59')
    AND DAYOFWEEK(t.tanggal) != 5  -- Exclude Thursdays
    GROUP BY p.id_produk, p.nama_produk
    ORDER BY total_terjual DESC
    LIMIT 5
");

// Data grafik penjualan per kategori
$kategori_penjualan_query = mysqli_query($conn, "
    SELECT p.kategori, SUM(dt.jumlah) as total_terjual
    FROM detail_transaksi dt
    JOIN produk p ON dt.id_produk = p.id_produk
    JOIN transaksi t ON dt.id_transaksi = t.id_transaksi
    WHERE t.tanggal >= '$start_date 00:00:00' AND t.tanggal <= CONCAT(CURDATE(), ' 23:59:59')
    AND DAYOFWEEK(t.tanggal) != 5  -- Exclude Thursdays
    GROUP BY p.kategori
    ORDER BY total_terjual DESC
");

// Data grafik pendapatan harian
$pendapatan_query = mysqli_query($conn, "
    SELECT DATE(tanggal) as tanggal, SUM(grand_total) as pendapatan
    FROM transaksi
    WHERE tanggal >= '$start_date 00:00:00' AND tanggal <= CONCAT(CURDATE(), ' 23:59:59')
    AND DAYOFWEEK(tanggal) != 5  -- Exclude Thursdays
    GROUP BY DATE(tanggal)
    ORDER BY tanggal ASC
");

// Data grafik perbandingan hot vs ice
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
    WHERE t.tanggal >= '$start_date 00:00:00' AND t.tanggal <= CONCAT(CURDATE(), ' 23:59:59')
    AND DAYOFWEEK(t.tanggal) != 5  -- Exclude Thursdays
    AND (dt.harga = p.harga_hot OR dt.harga = p.harga_ice)
    GROUP BY 
        CASE 
            WHEN dt.harga = p.harga_hot THEN 'Hot'
            WHEN dt.harga = p.harga_ice THEN 'Ice'
            ELSE 'Unknown'
        END
");

$labels = [];
$data = [];
$pendapatan = [];
$labels_produk = [];
$data_produk = [];
$labels_kategori = [];
$data_kategori = [];
$labels_pendapatan = [];
$data_pendapatan = [];
$labels_hot_ice = [];
$data_hot_ice = [];

while ($row = mysqli_fetch_assoc($grafik_query)) {
    $labels[] = date('d M', strtotime($row['tanggal']));
    $data[] = $row['jumlah'];
    $pendapatan[] = $row['pendapatan'];
}

while ($row = mysqli_fetch_assoc($produk_terlaris_query)) {
    $labels_produk[] = $row['nama_produk'];
    $data_produk[] = $row['total_terjual'];
}

while ($row = mysqli_fetch_assoc($kategori_penjualan_query)) {
    $labels_kategori[] = $row['kategori'];
    $data_kategori[] = $row['total_terjual'];
}

while ($row = mysqli_fetch_assoc($pendapatan_query)) {
    $labels_pendapatan[] = date('d M', strtotime($row['tanggal']));
    $data_pendapatan[] = $row['pendapatan'];
}

while ($row = mysqli_fetch_assoc($hot_ice_query)) {
    $labels_hot_ice[] = $row['jenis'];
    $data_hot_ice[] = $row['total_terjual'];
}

// Jika tidak ada data, berikan nilai default
if (empty($labels)) {
    $labels = ['Tidak ada data'];
    $data = [0];
}

if (empty($labels_produk)) {
    $labels_produk = ['Tidak ada data'];
    $data_produk = [0];
}

if (empty($labels_kategori)) {
    $labels_kategori = ['Tidak ada data'];
    $data_kategori = [0];
}

if (empty($labels_pendapatan)) {
    $labels_pendapatan = ['Tidak ada data'];
    $data_pendapatan = [0];
}

if (empty($labels_hot_ice)) {
    $labels_hot_ice = ['Tidak ada data'];
    $data_hot_ice = [0];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Inventori Kafe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        @font-face {
            font-family: "eFootball-Stencil";
            src: url("../assets/font/eFootballStencil-Regular.ttf");
        }

        @font-face {
            font-family: "eFootball-Bold";
            src: url("../assets/font/eFootballSans-Bold.ttf");
        }

        @font-face {
            font-family: "eFootball-Regular";
            src: url("../assets/font/eFootballSans-Regular.ttf");
        }

        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            font-family: "eFootball-Regular", sans-serif;
            background: url(../assets/img/bgdark.png);
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
        }

        .bg-primary-dark {
            background-color: #0a58ca !important;
        }

        .bg-danger-dark {
            background-color: #b02a37 !important;
        }

        .bg-success-dark {
            background-color: #146c43 !important;
        }

        .bg-info-dark {
            background-color: #087990 !important;
        }

        .bg-warning-dark {
            background-color: #997404 !important;
        }

        .card {
            border: 4px solid #000 !important;
            border-radius: 20px;
            box-shadow: 4px 4px 0px #000;
            transition: all 0.2s ease-out;
            position: relative;
            overflow: hidden;
            height: 100%;
            background: #fff;
        }

        .card:hover {
            transform: scale(1.05);
            box-shadow: 6px 6px 0px #000;
            cursor: pointer;
        }

        .card:active {
            transform: scale(1);
            box-shadow: 2px 2px 0px #000;
        }

        .card-body {
            padding: 1.5rem;
            position: relative;
            z-index: 1;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .card-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .card-title i {
            font-size: 1.2rem;
        }

        .card-text {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .card-text small {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .card .overlay-icon {
            position: absolute;
            right: -20px;
            bottom: -20px;
            font-size: 8rem;
            opacity: 0.1;
            z-index: 0;
        }

        /* Text colors for each card type */
        .bg-primary-subtle .card-title,
        .bg-primary-subtle .card-text,
        .bg-primary-subtle .card-text small {
            color: #0a58ca !important;
        }

        .bg-danger-subtle .card-title,
        .bg-danger-subtle .card-text,
        .bg-danger-subtle .card-text small {
            color: #b02a37 !important;
        }

        .bg-success-subtle .card-title,
        .bg-success-subtle .card-text,
        .bg-success-subtle .card-text small {
            color: #146c43 !important;
        }

        .bg-info-subtle .card-title,
        .bg-info-subtle .card-text,
        .bg-info-subtle .card-text small {
            color: #087990 !important;
        }

        .bg-warning-subtle .card-title,
        .bg-warning-subtle .card-text,
        .bg-warning-subtle .card-text small {
            color: #997404 !important;
        }

        .chart-container {
            background: white;
            border: 4px solid #000;
            border-radius: 20px;
            box-shadow: 4px 4px 0px #000;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .btn-outline-primary {
            border: 2px solid rgb(13, 13, 97) !important;
            color: rgb(13, 13, 97) !important;
            border-radius: 10px;
            font-weight: 600;
            box-shadow: 2px 2px 0px #000;
            transition: all 0.2s ease-out;
            background-color: transparent !important;
        }

        .btn-outline-primary:hover,
        .btn-outline-primary.active {
            background-color: rgb(13, 13, 97) !important;
            color: white !important;
            box-shadow: 4px 4px 0px #000;
            transform: translate(-2px, -2px);
            border-color: rgb(13, 13, 97) !important;
            border: 2px solid rgb(13, 13, 97) !important;
        }

        .btn-outline-primary.active {
            background-color: rgb(13, 13, 97) !important;
            color: white !important;
            border-color: rgb(13, 13, 97) !important;
            border: 2px solid rgb(13, 13, 97) !important;
        }

        /* Additional specific styling for period filter buttons */
        .btn-group .btn-outline-primary {
            border: 2px solid rgb(13, 13, 97) !important;
            border-color: rgb(13, 13, 97) !important;
        }

        .btn-group .btn-outline-primary:hover,
        .btn-group .btn-outline-primary.active {
            border: 2px solid rgb(13, 13, 97) !important;
            border-color: rgb(13, 13, 97) !important;
        }

        /* Clock styles */
        #realtimeClock {
            color: white !important;
            margin-top: 0.6rem !important;
            display: block !important;
            visibility: visible !important;
            opacity: 1 !important;
            position: relative !important;
            z-index: 1000 !important;
            text-align: right !important;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5) !important;
        }

        #realtimeClock div:first-child {
            font-size: 1.2rem !important;
            font-weight: bold !important;
            margin-bottom: 0.2rem !important;
        }

        #realtimeClock div:last-child {
            font-size: 0.9rem !important;
            opacity: 0.9 !important;
        }

        /* Specific styling for period filter buttons */
        .btn-group .btn-outline-primary {
            border: 2px solid rgb(13, 13, 97) !important;
            border-color: rgb(13, 13, 97) !important;
        }

        .btn-group .btn-outline-primary:hover,
        .btn-group .btn-outline-primary.active {
            border: 2px solid rgb(13, 13, 97) !important;
            border-color: rgb(13, 13, 97) !important;
        }
    </style>
</head>

<body>
    <?php include '../includes/header.php'; ?>

    <main style="padding-top: 1rem;">
        <div class="container-fluid">
            <!-- Clock Section -->
            <div class="row mb-3">
                <div class="col-12">
                    <div class="d-flex justify-content-end">
                        <!-- The clock element was moved and is now part of the header section -->
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="mb-3">
                        <h2 style="color: white;" class="mb-0">Dashboard</h2>
                        <div class="d-flex justify-content-between align-items-baseline">
                            <div>
                                <div style="font-size: 1.2rem; color: rgb(224, 224, 26); margin-top: 0;" class="mb-1">
                                    <?php echo $greeting; ?>, <?php echo htmlspecialchars($user_data['nama_lengkap']); ?>!
                                </div>
                                <p style="font-size: 0.9rem; color: white; margin-bottom: 0;">
                                    Selamat datang di inventori daun teduh cafe.
                                </p>
                            </div>
                            <!-- Realtime Clock and Date -->
                            <div id="realtimeClock" style="color: white; margin-top: 0.6rem;">
                                <div style="font-size: 1.2rem; font-weight: bold;">
                                    <?php echo date('H:i:s'); ?>
                                </div>
                                <div style="font-size: 0.9rem;">
                                    <?php
                                    $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][date('w')];
                                    $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][date('n') - 1];
                                    echo $hari . ', ' . date('d') . ' ' . $bulan . ' ' . date('Y');
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Time Filter -->
            <?php if ($user_data['role'] === 'admin') : ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card bg-light" style="transform: none !important; box-shadow: none !important;">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="card-title mb-0">Filter Waktu</h5>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-outline-primary active" data-period="today" style="border-color: rgb(13, 13, 97) !important; border: 2px solid rgb(13, 13, 97) !important;">Hari Ini</button>
                                        <button type="button" class="btn btn-outline-primary" data-period="week" style="border-color: rgb(13, 13, 97) !important; border: 2px solid rgb(13, 13, 97) !important;">Minggu Ini</button>
                                        <button type="button" class="btn btn-outline-primary" data-period="month" style="border-color: rgb(13, 13, 97) !important; border: 2px solid rgb(13, 13, 97) !important;">Bulan Ini</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Top Row Cards -->
            <div class="row mb-4">
                <!-- Total Produk Card -->
                <div class="col-md-3">
                    <div class="card bg-primary-subtle text-primary">
                        <div class="card-body">
                            <h5 class="card-title">
                                <i class="bi bi-box-seam"></i>
                                Total Produk
                            </h5>
                            <h2 class="card-text" id="totalProduk"><?php echo $total_produk; ?></h2>
                            <p class="card-text"><small>Jumlah produk yang tersedia</small></p>
                            <i class="bi bi-box-seam overlay-icon"></i>
                        </div>
                    </div>
                </div>

                <!-- Stok Menipis Card -->
                <div class="col-md-3">
                    <div class="card bg-danger-subtle text-danger">
                        <div class="card-body">
                            <h5 class="card-title">
                                <i class="bi bi-exclamation-triangle"></i>
                                Stok Menipis
                            </h5>
                            <h2 class="card-text" id="stokMenipis"><?php echo $stok_menipis; ?></h2>
                            <p class="card-text"><small>Bahan yang perlu di-restock</small></p>
                            <i class="bi bi-exclamation-triangle overlay-icon"></i>
                        </div>
                    </div>
                </div>

                <?php if ($user_data['role'] === 'admin') : ?>
                    <!-- Transaksi Hari Ini Card -->
                    <div class="col-md-3">
                        <div class="card bg-success-subtle text-success">
                            <div class="card-body">
                                <h5 class="card-title">
                                    <i class="bi bi-cart-check"></i>
                                    Transaksi Hari Ini
                                </h5>
                                <h2 class="card-text" id="transaksiHariIni"><?php echo $transaksi_hari_ini; ?></h2>
                                <p class="card-text"><small>Jumlah transaksi hari ini</small></p>
                                <i class="bi bi-cart-check overlay-icon"></i>
                            </div>
                        </div>
                    </div>
                <?php else : ?>
                    <!-- Transaksi Hari Ini Card (Staff) -->
                    <div class="col-md-3">
                        <div class="card bg-success-subtle text-success">
                            <div class="card-body">
                                <h5 class="card-title">
                                    <i class="bi bi-cart-check"></i>
                                    Transaksi Hari Ini
                                </h5>
                                <h2 class="card-text" id="transaksiHariIni"><?php echo $transaksi_hari_ini; ?></h2>
                                <p class="card-text"><small>Jumlah transaksi hari ini</small></p>
                                <i class="bi bi-cart-check overlay-icon"></i>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Produk per Kategori Card -->
                <div class="col-md-3">
                    <div class="card bg-info-subtle text-info">
                        <div class="card-body">
                            <h5 class="card-title">
                                <i class="bi bi-tags"></i>
                                Produk per Kategori
                            </h5>
                            <?php
                            $total_kategori = mysqli_num_rows($produk_per_kategori_query);
                            ?>
                            <h2 class="card-text"><?php echo $total_kategori; ?> Kategori</h2>
                            <p class="card-text"><small>Total kategori produk</small></p>
                            <i class="bi bi-tags overlay-icon"></i>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($user_data['role'] === 'admin') : ?>
                <!-- Admin Bottom Row Cards -->
                <div class="row mb-4">
                    <!-- Pendapatan Hari Ini Card -->
                    <div class="col-md-4">
                        <div class="card bg-success-subtle text-success">
                            <div class="card-body">
                                <h5 class="card-title">
                                    <i class="bi bi-cash-stack"></i>
                                    Pendapatan Hari Ini
                                </h5>
                                <?php
                                $query = "SELECT SUM(dt.jumlah * dt.harga) as total 
                                    FROM detail_transaksi dt 
                                    JOIN transaksi t ON dt.id_transaksi = t.id_transaksi 
                                    WHERE DATE(t.tanggal) = '$today'";
                                $result = mysqli_query($conn, $query);
                                $pendapatan = mysqli_fetch_assoc($result)['total'] ?? 0;
                                ?>
                                <h2 class="card-text" id="pendapatanHariIni">Rp <?php echo number_format($pendapatan, 0, ',', '.'); ?></h2>
                                <p class="card-text"><small>Total pendapatan hari ini</small></p>
                            </div>
                        </div>
                    </div>

                    <!-- Produk Terlaris Card -->
                    <div class="col-md-4">
                        <div class="card bg-warning-subtle text-warning">
                            <div class="card-body">
                                <h5 class="card-title">
                                    <i class="bi bi-trophy"></i>
                                    Produk Terlaris Hari Ini
                                </h5>
                                <?php
                                $query = "SELECT p.nama_produk, SUM(dt.jumlah) as total_penjualan 
                                    FROM detail_transaksi dt 
                                    JOIN produk p ON dt.id_produk = p.id_produk 
                                    JOIN transaksi t ON dt.id_transaksi = t.id_transaksi
                                    WHERE DATE(t.tanggal) = '$today' 
                                    GROUP BY p.id_produk, p.nama_produk 
                                    ORDER BY total_penjualan DESC 
                                    LIMIT 1";
                                $result = mysqli_query($conn, $query);
                                $produk_terlaris = mysqli_fetch_assoc($result);
                                ?>
                                <h2 class="card-text" id="produkTerlaris"><?php echo $produk_terlaris ? htmlspecialchars($produk_terlaris['nama_produk']) : '-'; ?></h2>
                                <p class="card-text"><small>Produk dengan penjualan terbanyak</small></p>
                                <i class="bi bi-trophy overlay-icon"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Rata-rata Transaksi Card -->
                    <div class="col-md-4">
                        <div class="card bg-primary-subtle text-primary">
                            <div class="card-body">
                                <h5 class="card-title">
                                    <i class="bi bi-graph-up"></i>
                                    Rata-rata Transaksi
                                </h5>
                                <?php
                                $query = "SELECT AVG(subquery.total) as rata_rata 
                                    FROM (
                                        SELECT SUM(dt.jumlah * dt.harga) as total 
                                        FROM detail_transaksi dt 
                                        JOIN transaksi t ON dt.id_transaksi = t.id_transaksi 
                                        WHERE DATE(t.tanggal) = '$today'
                                        GROUP BY t.id_transaksi
                                    ) as subquery";
                                $result = mysqli_query($conn, $query);
                                $rata_rata = mysqli_fetch_assoc($result)['rata_rata'] ?? 0;
                                ?>
                                <h2 class="card-text" id="rataRataTransaksi">Rp <?php echo number_format($rata_rata, 0, ',', '.'); ?></h2>
                                <p class="card-text"><small>Rata-rata nilai transaksi hari ini</small></p>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else : ?>
                <!-- Staff Information Row -->
                <div class="row mb-4">
                    <!-- Daftar Stok Menipis -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">
                                    <i class="bi bi-exclamation-triangle"></i>
                                    Daftar Bahan yang Perlu Di-restock
                                </h5>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Nama Bahan</th>
                                                <th>Stok Tersedia</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $stok_menipis_query = mysqli_query($conn, "SELECT * FROM bahan WHERE stok < 5 ORDER BY stok ASC");
                                            while ($bahan = mysqli_fetch_assoc($stok_menipis_query)) {
                                                $status_class = $bahan['stok'] == 0 ? 'danger' : 'warning';
                                                $status_text = $bahan['stok'] == 0 ? 'Habis' : 'Menipis';
                                                echo "<tr>
                                                <td>" . htmlspecialchars($bahan['nama_bahan']) . "</td>
                                                <td>" . $bahan['stok'] . "</td>
                                                <td><span class='badge bg-" . $status_class . "'>" . $status_text . "</span></td>
                                            </tr>";
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Daftar Produk per Kategori -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">
                                    <i class="bi bi-tags"></i>
                                    Daftar Produk per Kategori
                                </h5>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Kategori</th>
                                                <th>Jumlah Produk</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            mysqli_data_seek($produk_per_kategori_query, 0);
                                            while ($kategori = mysqli_fetch_assoc($produk_per_kategori_query)) {
                                                echo "<tr>
                                                <td>" . htmlspecialchars($kategori['kategori']) . "</td>
                                                <td>" . $kategori['jumlah'] . "</td>
                                            </tr>";
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Graph Section -->
            <?php if ($user_data['role'] === 'admin') : ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Grafik Penjualan</h5>
                                <div style="height: 400px; position: relative;">
                                    <canvas id="salesChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Additional Charts -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Produk Terlaris</h5>
                                <div style="height: 400px; position: relative;">
                                    <canvas id="productChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Penjualan per Kategori</h5>
                                <div style="height: 400px; position: relative;">
                                    <canvas id="categoryChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- New Charts Row -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Pendapatan Minggu ini</h5>
                                <div style="height: 400px; position: relative;">
                                    <canvas id="revenueChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Perbandingan Hot vs Ice</h5>
                                <div style="height: 400px; position: relative;">
                                    <canvas id="hotIceChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Realtime Clock and Date
        function updateClock() {
            const now = new Date();

            // Format waktu ke format Indonesia
            const jam = String(now.getHours()).padStart(2, '0');
            const menit = String(now.getMinutes()).padStart(2, '0');
            const detik = String(now.getSeconds()).padStart(2, '0');
            const timeString = `${jam}:${menit}:${detik}`;

            // Format tanggal ke format Indonesia
            const hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][now.getDay()];
            const bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][now.getMonth()];
            const tanggal = now.getDate();
            const tahun = now.getFullYear();
            const dateString = `${hari}, ${tanggal} ${bulan} ${tahun}`;

            const clockElement = document.getElementById('realtimeClock');
            if (clockElement) {
                clockElement.innerHTML = `
                    <div style="font-size: 1.2rem; font-weight: bold;">${timeString}</div>
                    <div style="font-size: 0.9rem;">${dateString}</div>
                `;
            }
        }

        // Make sure the clock starts immediately when the page loads
        document.addEventListener('DOMContentLoaded', function() {
            updateClock();
            // Update clock every second
            setInterval(updateClock, 1000);
        });

        // Declare global chart variables
        let salesChart, productChart, categoryChart, revenueChart, hotIceChart;

        // Sales Chart
        const salesCtx = document.getElementById('salesChart').getContext('2d');
        salesChart = new Chart(salesCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($labels); ?>,
                datasets: [{
                    label: 'Jumlah Transaksi',
                    data: <?php echo json_encode($data); ?>,
                    borderColor: '#f5d300',
                    backgroundColor: 'rgba(245, 211, 0, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    title: {
                        display: true,
                        text: 'Grafik Penjualan Minggu ini',
                        font: {
                            size: 16,
                            family: 'eFootball-Regular'
                        }
                    },
                    legend: {
                        display: true,
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        // Product Chart
        const productCtx = document.getElementById('productChart').getContext('2d');
        productChart = new Chart(productCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($labels_produk); ?>,
                datasets: [{
                    data: <?php echo json_encode($data_produk); ?>,
                    backgroundColor: [
                        '#f5d300',
                        '#ff6b6b',
                        '#4ecdc4',
                        '#45b7d1',
                        '#96ceb4'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    title: {
                        display: true,
                        text: 'Produk Terlaris',
                        font: {
                            size: 16,
                            family: 'eFootball-Regular'
                        }
                    },
                    legend: {
                        position: 'right',
                        labels: {
                            boxWidth: 15,
                            padding: 15
                        }
                    }
                }
            }
        });

        // Category Chart
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        categoryChart = new Chart(categoryCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($labels_kategori); ?>,
                datasets: [{
                    label: 'Jumlah Terjual',
                    data: <?php echo json_encode($data_kategori); ?>,
                    backgroundColor: '#f5d300',
                    borderColor: '#000',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    title: {
                        display: true,
                        text: 'Penjualan per Kategori',
                        font: {
                            size: 16,
                            family: 'eFootball-Regular'
                        }
                    },
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        revenueChart = new Chart(revenueCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($labels_pendapatan); ?>,
                datasets: [{
                    label: 'Pendapatan (Rp)',
                    data: <?php echo json_encode($data_pendapatan); ?>,
                    backgroundColor: '#4ecdc4',
                    borderColor: '#000',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    title: {
                        display: true,
                        text: 'Pendapatan Minggu ini',
                        font: {
                            size: 16,
                            family: 'eFootball-Regular'
                        }
                    },
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Rp ' + context.raw.toLocaleString('id-ID');
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'Rp ' + value.toLocaleString('id-ID');
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        // Hot vs Ice Chart
        const hotIceCtx = document.getElementById('hotIceChart').getContext('2d');
        hotIceChart = new Chart(hotIceCtx, {
            type: 'pie',
            data: {
                labels: <?php echo json_encode($labels_hot_ice); ?>,
                datasets: [{
                    data: <?php echo json_encode($data_hot_ice); ?>,
                    backgroundColor: [
                        '#ff6b6b', // Hot
                        '#4ecdc4' // Ice
                    ],
                    borderColor: '#000',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    title: {
                        display: true,
                        text: 'Perbandingan Penjualan Hot vs Ice',
                        font: {
                            size: 16,
                            family: 'eFootball-Regular'
                        }
                    },
                    legend: {
                        position: 'right',
                        labels: {
                            boxWidth: 15,
                            padding: 15
                        }
                    }
                }
            }
        });

        // Time Filter Functionality
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('[data-period]').forEach(button => {
                button.addEventListener('click', function() {
                    const period = this.dataset.period;

                    // Remove active class from all buttons
                    document.querySelectorAll('[data-period]').forEach(btn => {
                        btn.classList.remove('active');
                    });
                    // Add active class to clicked button
                    this.classList.add('active');

                    // Show loading state
                    const cards = document.querySelectorAll('.card:not(.bg-light)');
                    cards.forEach(card => {
                        card.style.opacity = '0.5';
                    });

                    // Make AJAX request to get new data
                    fetch('get_dashboard_data.php?period=' + period)
                        .then(response => {
                            if (!response.ok) {
                                return response.json().then(err => {
                                    throw new Error(err.message || 'Terjadi kesalahan saat mengambil data');
                                });
                            }
                            return response.json();
                        })
                        .then(data => {
                            if (data.error) {
                                throw new Error(data.message || 'Terjadi kesalahan saat mengambil data');
                            }

                            // Update period text
                            let periodText = '';
                            switch (period) {
                                case 'today':
                                    periodText = 'Hari Ini';
                                    break;
                                case 'week':
                                    periodText = 'Minggu ini';
                                    break;
                                case 'month':
                                    periodText = 'Bulan Ini';
                                    break;
                            }

                            // Update Sales Chart
                            salesChart.data.labels = data.labels;
                            salesChart.data.datasets[0].data = data.data;
                            salesChart.options.plugins.title.text = 'Grafik Penjualan ' + periodText;
                            salesChart.update();

                            // Update Product Chart
                            productChart.data.labels = data.labels_produk;
                            productChart.data.datasets[0].data = data.data_produk;
                            productChart.options.plugins.title.text = 'Produk Terlaris ' + periodText;
                            productChart.update();

                            // Update Category Chart
                            categoryChart.data.labels = data.labels_kategori;
                            categoryChart.data.datasets[0].data = data.data_kategori;
                            categoryChart.options.plugins.title.text = 'Penjualan per Kategori ' + periodText;
                            categoryChart.update();

                            // Update Revenue Chart
                            revenueChart.data.labels = data.labels_pendapatan;
                            revenueChart.data.datasets[0].data = data.data_pendapatan;
                            revenueChart.options.plugins.title.text = 'Pendapatan ' + periodText;
                            revenueChart.update();

                            // Update Hot vs Ice Chart
                            hotIceChart.data.labels = data.labels_hot_ice;
                            hotIceChart.data.datasets[0].data = data.data_hot_ice;
                            hotIceChart.options.plugins.title.text = 'Perbandingan Hot vs Ice ' + periodText;
                            hotIceChart.update();

                            // Update card titles and texts
                            const cardTitles = document.querySelectorAll('.card-title');
                            cardTitles.forEach(title => {
                                const text = title.textContent;
                                if (text.includes('Transaksi')) {
                                    title.textContent = 'Transaksi ' + periodText;
                                } else if (text.includes('Produk Terlaris')) {
                                    title.textContent = 'Produk Terlaris ' + periodText;
                                } else if (text.includes('Pendapatan')) {
                                    title.textContent = 'Pendapatan ' + periodText;
                                } else if (text.includes('Rata-rata Transaksi')) {
                                    title.textContent = 'Rata-rata Transaksi ' + periodText;
                                }
                            });

                            // Update card values
                            document.getElementById('totalProduk').textContent = data.total_produk;
                            document.getElementById('stokMenipis').textContent = data.stok_menipis;
                            document.getElementById('transaksiHariIni').textContent = data.transaksi_hari_ini;
                            document.getElementById('produkTerlaris').textContent = data.produk_terlaris;
                            document.getElementById('pendapatanHariIni').textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(data.pendapatan_hari_ini);
                            document.getElementById('rataRataTransaksi').textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(data.rata_rata_transaksi);

                            // Update card descriptions
                            const cardDescriptions = document.querySelectorAll('.card-text small');
                            cardDescriptions.forEach(desc => {
                                const text = desc.textContent;
                                if (text.includes('hari ini')) {
                                    desc.textContent = text.replace('hari ini', periodText.toLowerCase());
                                } else if (text.includes('Jumlah transaksi')) {
                                    desc.textContent = 'Jumlah transaksi ' + periodText.toLowerCase();
                                } else if (text.includes('Produk dengan penjualan terbanyak')) {
                                    desc.textContent = 'Produk dengan penjualan terbanyak ' + periodText.toLowerCase();
                                } else if (text.includes('Total pendapatan')) {
                                    desc.textContent = 'Total pendapatan ' + periodText.toLowerCase();
                                } else if (text.includes('Rata-rata nilai transaksi')) {
                                    desc.textContent = 'Rata-rata nilai transaksi ' + periodText.toLowerCase();
                                }
                            });

                            cards.forEach(card => {
                                card.style.opacity = '1';
                            });

                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert(error.message || 'Terjadi kesalahan saat mengambil data');
                            cards.forEach(card => {
                                card.style.opacity = '1';
                            });
                        });
                });
            });
        });

        // Update jam sibuk setiap detik
        function updateJamSibuk() {
            const jamSibukElement = document.getElementById('jamSibuk');
            if (jamSibukElement) {
                const now = new Date();
                const jam = String(now.getHours()).padStart(2, '0');
                const menit = String(now.getMinutes()).padStart(2, '0');
                const detik = String(now.getSeconds()).padStart(2, '0');
                jamSibukElement.textContent = `${jam}:${menit}:${detik}`;
            }
        }

        // Update jam sibuk setiap detik
        setInterval(updateJamSibuk, 1000);
        updateJamSibuk(); // Panggil sekali saat halaman dimuat
    </script>
</body>

</html>