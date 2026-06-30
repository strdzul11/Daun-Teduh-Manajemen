<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/user_functions.php';
require_once '../includes/access_control.php';

// Pastikan ini adalah request POST dan memiliki parameter bayar
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['bayar'])) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Metode request tidak valid atau parameter pembayaran tidak lengkap.']);
    exit;
}

// Set header untuk JSON response
header('Content-Type: application/json');

// Enable error reporting untuk debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Cek koneksi database (dari config.php)
if (!$conn) {
    echo json_encode(['status' => 'error', 'message' => 'Koneksi database gagal. Silakan periksa konfigurasi database.']);
    exit;
}

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Anda belum login. Silakan login terlebih dahulu.']);
    exit;
}

// Cek apakah keranjang kosong
if (!isset($_SESSION['keranjang']) || empty($_SESSION['keranjang'])) {
    echo json_encode(['status' => 'error', 'message' => 'Keranjang belanja kosong. Silakan tambahkan produk terlebih dahulu.']);
    exit;
}

// Validasi stok bahan baku secara akumulatif sebelum simpan
$requirements = [];
foreach ($_SESSION['keranjang'] as $item) {
    $id_produk = trim($item['id_produk']);
    $tipe = $item['tipe'];
    $jumlah = (int)$item['jumlah'];
    
    $r_stmt = $conn->prepare("
        SELECT r.id_bahan, r.jumlah_dibutuhkan, b.nama_bahan, b.stok, b.satuan 
        FROM resep r 
        JOIN bahan b ON r.id_bahan = b.id_bahan 
        WHERE r.id_produk = ? AND r.tipe = ?
    ");
    $r_stmt->bind_param("ss", $id_produk, $tipe);
    $r_stmt->execute();
    $r_result = $r_stmt->get_result();
    
    while ($row = $r_result->fetch_assoc()) {
        $id_bahan = $row['id_bahan'];
        $kebutuhan = (float)$row['jumlah_dibutuhkan'] * $jumlah;
        
        if (!isset($requirements[$id_bahan])) {
            $requirements[$id_bahan] = [
                'nama_bahan' => $row['nama_bahan'],
                'stok' => (float)$row['stok'],
                'satuan' => $row['satuan'],
                'kebutuhan' => 0.0
            ];
        }
        $requirements[$id_bahan]['kebutuhan'] += $kebutuhan;
    }
    $r_stmt->close();
}

foreach ($requirements as $id_bahan => $data) {
    if ($data['kebutuhan'] > $data['stok']) {
        $kurang = $data['kebutuhan'] - $data['stok'];
        echo json_encode([
            'status' => 'error', 
            'message' => "Stok bahan baku '" . $data['nama_bahan'] . "' tidak mencukupi untuk transaksi ini.\nDibutuhkan: " . $data['kebutuhan'] . " " . $data['satuan'] . ", Stok saat ini: " . $data['stok'] . " " . $data['satuan'] . " (Kurang: " . $kurang . " " . $data['satuan'] . ")."
        ]);
        exit;
    }
}


// Validasi input
$total = filter_var($_POST['total'], FILTER_VALIDATE_FLOAT);
$dibayar = filter_var($_POST['dibayar'], FILTER_VALIDATE_FLOAT);
$diskon = isset($_POST['diskon']) ? filter_var($_POST['diskon'], FILTER_VALIDATE_FLOAT) : 0.0;
$grand_total = isset($_POST['grand_total']) ? filter_var($_POST['grand_total'], FILTER_VALIDATE_FLOAT) : $total;
$id_pelanggan = !empty($_POST['id_pelanggan']) ? (int)$_POST['id_pelanggan'] : null;
$metode_bayar = !empty($_POST['metode_bayar']) ? $_POST['metode_bayar'] : 'cash';

if ($total === false || $dibayar === false || $total <= 0 || $dibayar <= 0) {
    echo json_encode(['status' => 'error', 'message' => "Nilai total atau pembayaran tidak valid. Total: $total, Dibayar: $dibayar"]);
    exit;
}

// Hitung kembalian
$kembalian = $dibayar - $grand_total;

// Validasi apakah pembayaran cukup
if ($kembalian < 0) {
     echo json_encode(['status' => 'error', 'message' => "Pembayaran tidak mencukupi. Kurang: Rp" . number_format(abs($kembalian), 0, ',', '.')]);
     exit;
}

$tanggal = date('Y-m-d H:i:s');
$tanggalKode = date('Ymd');

// Mulai transaksi database
mysqli_begin_transaction($conn);

try {
    // Ambil id_kasir dari user id login
    $id_user_login = $_SESSION['user_id'];
    $kasirQuery = mysqli_query($conn, "SELECT id_kasir FROM kasir WHERE id_user = '$id_user_login'");
    $kasirRow = mysqli_fetch_assoc($kasirQuery);
    $id_kasir = $kasirRow ? (int)$kasirRow['id_kasir'] : null;

    // Ambil jumlah transaksi hari ini
    $stmt = $conn->prepare("SELECT COUNT(*) as jumlah FROM transaksi WHERE DATE(tanggal) = CURDATE()");
    if (!$stmt) {
        throw new Exception("Error: Gagal menyiapkan query untuk menghitung transaksi. " . $conn->error);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    $jumlahHariIni = (int)$data['jumlah'] + 1;

    $nomorUrut = str_pad($jumlahHariIni, 3, '0', STR_PAD_LEFT);
    $id_transaksi = "TRX" . $tanggalKode . $nomorUrut;

    // Insert transaksi utama (dengan diskon, grand_total, metode_bayar, id_pelanggan, id_kasir)
    $stmt = $conn->prepare("INSERT INTO transaksi (id_transaksi, id_pelanggan, id_kasir, tanggal, total, diskon, grand_total, metode_bayar, dibayar, kembalian, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'berhasil')");
    if (!$stmt) {
        throw new Exception("Error: Gagal menyiapkan query untuk menyimpan transaksi. " . $conn->error);
    }
    
    $stmt->bind_param("siisdddsdd", 
        $id_transaksi,
        $id_pelanggan,
        $id_kasir,
        $tanggal,
        $total,
        $diskon,
        $grand_total,
        $metode_bayar,
        $dibayar,
        $kembalian
    );
    if (!$stmt->execute()) {
        throw new Exception("Error: Gagal menyimpan data transaksi. " . $stmt->error);
    }

    // Insert detail transaksi
    $stmt_detail = $conn->prepare("INSERT INTO detail_transaksi (id_transaksi, id_produk, tipe, jumlah, harga, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
    if (!$stmt_detail) {
        throw new Exception("Error: Gagal menyiapkan query untuk menyimpan detail transaksi. " . $conn->error);
    }
    
    // Log isi keranjang SEBELUM diproses
    error_log("DEBUG BAYAR: Isi keranjang sebelum proses bayar: " . print_r($_SESSION['keranjang'], true));

    foreach ($_SESSION['keranjang'] as $item) {
        // Trim whitespace dari id_produk sebelum digunakan
        $current_id_produk = trim($item['id_produk']);
        $current_tipe = !empty($item['tipe']) ? $item['tipe'] : 'hot';

        // Pengecekan tambahan: Pastikan id_produk ada di tabel produk saat ini
        $check_stmt = $conn->prepare("SELECT COUNT(*) FROM produk WHERE id_produk = ?");
        if (!$check_stmt) {
            throw new Exception("Error menyiapkan query pengecekan produk untuk id " . $current_id_produk . ": " . $conn->error);
        } else {
            $check_stmt->bind_param("s", $current_id_produk);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result()->fetch_row();
            $product_exists = $check_result[0] > 0;
            $check_stmt->close();

            if (!$product_exists) {
                echo json_encode(['status' => 'error', 'message' => "Error Validasi PHP: Produk dengan id_produk '" . $current_id_produk . "' tidak ditemukan di database PRODUK saat pengecekan."]);
                exit;
            }
        }

        // Simpan ke detail_transaksi
        $stmt_detail->bind_param("sssiid", 
            $id_transaksi,
            $current_id_produk,
            $current_tipe,
            $item['jumlah'],
            $item['harga'],
            $item['subtotal']
        );
        if (!$stmt_detail->execute()) {
            throw new Exception("Error: Gagal menyimpan detail transaksi untuk produk '" . $current_id_produk . "'. " . $stmt_detail->error);
        }
    }
    $stmt_detail->close(); 

    // Update poin loyalty jika pelanggan (member) terdaftar
    if ($id_pelanggan !== null) {
        // Skema: Dapatkan 1 poin untuk kelipatan Rp 10.000 dari grand_total
        $poin_tambahan = floor($grand_total / 10000);
        if ($poin_tambahan > 0) {
            $updatePoinQuery = "UPDATE pelanggan SET poin_loyalty = poin_loyalty + ? WHERE id_pelanggan = ?";
            $stmt_poin = $conn->prepare($updatePoinQuery);
            if ($stmt_poin) {
                $stmt_poin->bind_param("ii", $poin_tambahan, $id_pelanggan);
                $stmt_poin->execute();
                $stmt_poin->close();
            }
        }
    }

    // Commit transaksi
    mysqli_commit($conn);

    // Hapus keranjang
    unset($_SESSION['keranjang']);

    // Berhasil, kirim response sukses dan ID transaksi
    echo json_encode(['status' => 'success', 'id_transaksi' => $id_transaksi]);
    exit;

} catch (Exception $e) {
    // Rollback jika terjadi error
    mysqli_rollback($conn);
    // Log status: Transaksi gagal
    error_log("DEBUG BAYAR: Transaksi gagal di-catch: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => "Terjadi kesalahan saat menyimpan transaksi: " . $e->getMessage()]); // Kirim error ke client
    exit;
}
?> 