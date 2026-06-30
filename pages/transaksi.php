<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/user_functions.php';
require_once '../includes/access_control.php';

// Cek login dan akses
requireLogin();
checkAccess('transaksi');

// Inisialisasi keranjang
if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

// --- FUNGSI UTILITY POS ---

// Fungsi untuk memvalidasi stok bahan baku secara akumulatif
function validateStock($conn, $additional_items) {
    $requirements = []; // key: id_bahan, value: details
    
    // Gabungkan keranjang saat ini dan item baru
    $all_items = [];
    if (isset($_SESSION['keranjang'])) {
        foreach ($_SESSION['keranjang'] as $item) {
            $key = $item['id_produk'] . '_' . $item['tipe'];
            if (!isset($all_items[$key])) {
                $all_items[$key] = [
                    'id_produk' => $item['id_produk'],
                    'tipe' => $item['tipe'],
                    'jumlah' => 0
                ];
            }
            $all_items[$key]['jumlah'] += $item['jumlah'];
        }
    }
    
    foreach ($additional_items as $item) {
        $key = $item['id_produk'] . '_' . $item['tipe'];
        if (!isset($all_items[$key])) {
            $all_items[$key] = [
                'id_produk' => $item['id_produk'],
                'tipe' => $item['tipe'],
                'jumlah' => 0
            ];
        }
        $all_items[$key]['jumlah'] += $item['jumlah'];
    }
    
    // Hitung kebutuhan bahan baku
    foreach ($all_items as $item) {
        $id_produk = $item['id_produk'];
        $tipe = $item['tipe'];
        $jumlah = $item['jumlah'];
        
        if ($jumlah <= 0) continue;
        
        $stmt = $conn->prepare("SELECT r.id_bahan, r.jumlah_dibutuhkan, b.nama_bahan, b.stok, b.satuan FROM resep r JOIN bahan b ON r.id_bahan = b.id_bahan WHERE r.id_produk = ? AND r.tipe = ?");
        $stmt->bind_param("ss", $id_produk, $tipe);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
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
        $stmt->close();
    }
    
    // Validasi kebutuhan vs stok
    foreach ($requirements as $id_bahan => $data) {
        if ($data['kebutuhan'] > $data['stok']) {
            $kurang = $data['kebutuhan'] - $data['stok'];
            return [
                'success' => false,
                'message' => "Stok bahan baku '" . $data['nama_bahan'] . "' tidak mencukupi. Dibutuhkan: " . $data['kebutuhan'] . " " . $data['satuan'] . ", Stok ada: " . $data['stok'] . " " . $data['satuan'] . " (Kurang: " . $kurang . " " . $data['satuan'] . ")"
            ];
        }
    }
    
    return ['success' => true];
}

// Fungsi untuk menghasilkan response HTML keranjang & data total
function getCartResponse($conn) {
    $total = 0;
    $html = '';
    
    if (isset($_SESSION['keranjang']) && !empty($_SESSION['keranjang'])) {
        foreach ($_SESSION['keranjang'] as $index => $item) {
            $total += $item['subtotal'];
            $html .= '<tr>
                <td>' . htmlspecialchars($item['nama_produk']) . '</td>
                <td>Rp' . number_format($item['harga'], 0, ',', '.') . '</td>
                <td>
                    <div class="input-group input-group-sm justify-content-center" style="width: 110px; margin: 0 auto;">
                        <button class="btn btn-warning btn-sm py-0 px-2 border-warning" type="button" onclick="changeQty(' . $index . ', -1)">-</button>
                        <span class="input-group-text bg-transparent text-warning py-0 px-2 border-warning" id="qty-' . $index . '">' . $item['jumlah'] . '</span>
                        <button class="btn btn-warning btn-sm py-0 px-2 border-warning" type="button" onclick="changeQty(' . $index . ', 1)">+</button>
                    </div>
                </td>
                <td>Rp' . number_format($item['subtotal'], 0, ',', '.') . '</td>
                <td>
                    <button type="button" onclick="deleteItem(' . $index . ')" class="btn btn-danger btn-sm">
                        <i class="bi bi-trash-fill"></i>
                    </button>
                </td>
            </tr>';
        }
    } else {
        $html .= '<tr><td colspan="5" class="text-center text-muted py-3">Keranjang belanja kosong</td></tr>';
    }
    
    $html .= '<tr class="table-secondary">
        <td colspan="3"><strong>Total</strong></td>
        <td colspan="2"><strong id="totalKotorText">Rp' . number_format($total, 0, ',', '.') . '</strong></td>
    </tr>';
    
    return [
        'status' => 'success',
        'cart_html' => $html,
        'total' => $total,
        'item_count' => count($_SESSION['keranjang'] ?? [])
    ];
}

// Fungsi untuk cek status stok produk untuk badge visual kartu produk
function getProductStockStatus($conn, $id_produk, $tipe) {
    $stmt = $conn->prepare("
        SELECT r.jumlah_dibutuhkan, b.stok, b.nama_bahan, b.satuan 
        FROM resep r 
        JOIN bahan b ON r.id_bahan = b.id_bahan 
        WHERE r.id_produk = ? AND r.tipe = ?
    ");
    $stmt->bind_param("ss", $id_produk, $tipe);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $status = 'tersedia'; // tersedia, terbatas, habis
    $reason = '';
    
    while ($row = $result->fetch_assoc()) {
        $stok_tersedia = (float)$row['stok'];
        $kebutuhan = (float)$row['jumlah_dibutuhkan'];
        
        if ($kebutuhan <= 0) continue;
        
        $portions = $stok_tersedia / $kebutuhan;
        
        if ($portions < 1) {
            $status = 'habis';
            $reason = "Bahan " . $row['nama_bahan'] . " habis";
            break;
        } elseif ($portions < 5) {
            $status = 'terbatas';
            $reason = "Stok " . $row['nama_bahan'] . " terbatas (" . floor($portions) . " porsi)";
        }
    }
    
    $stmt->close();
    return ['status' => $status, 'reason' => $reason];
}

// --- ENDPOINT AJAX UNTUK KERANJANG ---
if (isset($_GET['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest')) {
    header('Content-Type: application/json');
    
    // 1. Tambah ke keranjang
    if (isset($_POST['tambah'])) {
        $id_produk = $_POST['id_produk'];
        $tipe = $_POST['tipe'];
        $jumlah = isset($_POST['jumlah']) ? (int)$_POST['jumlah'] : 1;
        
        if ($jumlah < 1 || !in_array($tipe, ['hot', 'ice'])) {
            echo json_encode(['status' => 'error', 'message' => 'Data input tidak valid.']);
            exit;
        }
        
        // Cek stok (termasuk pertambahan jumlah baru)
        $stock_check = validateStock($conn, [
            ['id_produk' => $id_produk, 'tipe' => $tipe, 'jumlah' => $jumlah]
        ]);
        if (!$stock_check['success']) {
            echo json_encode(['status' => 'error', 'message' => $stock_check['message']]);
            exit;
        }
        
        // Ambil info produk
        $stmt = $conn->prepare("SELECT * FROM produk WHERE id_produk = ?");
        $stmt->bind_param("s", $id_produk);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$product) {
            echo json_encode(['status' => 'error', 'message' => 'Produk tidak ditemukan.']);
            exit;
        }
        
        $harga = ($tipe == 'hot') ? $product['harga_hot'] : $product['harga_ice'];
        if ($harga === null) {
            echo json_encode(['status' => 'error', 'message' => 'Tipe produk tidak tersedia.']);
            exit;
        }
        
        // Cari apakah produk dengan tipe sama sudah ada di keranjang untuk update qty
        $found = false;
        foreach ($_SESSION['keranjang'] as &$item) {
            if ($item['id_produk'] === $id_produk && $item['tipe'] === $tipe) {
                $item['jumlah'] += $jumlah;
                $item['subtotal'] = $item['harga'] * $item['jumlah'];
                $found = true;
                break;
            }
        }
        
        if (!$found) {
            $_SESSION['keranjang'][] = [
                'id_produk' => $id_produk,
                'nama_produk' => $product['nama_produk'] . " (" . strtoupper($tipe) . ")",
                'tipe' => $tipe,
                'harga' => $harga,
                'jumlah' => $jumlah,
                'subtotal' => $harga * $jumlah
            ];
        }
        
        echo json_encode(getCartResponse($conn));
        exit;
    }
    
    // 2. Update Quantity (Stepper)
    if (isset($_POST['update_qty'])) {
        $index = (int)$_POST['index'];
        $delta = (int)$_POST['delta'];
        
        if (isset($_SESSION['keranjang'][$index])) {
            $item = &$_SESSION['keranjang'][$index];
            $new_jumlah = $item['jumlah'] + $delta;
            
            if ($new_jumlah <= 0) {
                unset($_SESSION['keranjang'][$index]);
                $_SESSION['keranjang'] = array_values($_SESSION['keranjang']);
            } else {
                // Cek stok jika bertambah
                if ($delta > 0) {
                    $stock_check = validateStock($conn, [
                        ['id_produk' => $item['id_produk'], 'tipe' => $item['tipe'], 'jumlah' => $delta]
                    ]);
                    if (!$stock_check['success']) {
                        echo json_encode(['status' => 'error', 'message' => $stock_check['message']]);
                        exit;
                    }
                }
                
                $item['jumlah'] = $new_jumlah;
                $item['subtotal'] = $item['harga'] * $item['jumlah'];
            }
        }
        
        echo json_encode(getCartResponse($conn));
        exit;
    }
    
    // 3. Hapus item
    if (isset($_POST['hapus'])) {
        $index = (int)$_POST['index'];
        if (isset($_SESSION['keranjang'][$index])) {
            unset($_SESSION['keranjang'][$index]);
            $_SESSION['keranjang'] = array_values($_SESSION['keranjang']);
        }
        echo json_encode(getCartResponse($conn));
        exit;
    }
    
    // 4. Reset keranjang
    if (isset($_POST['reset'])) {
        $_SESSION['keranjang'] = [];
        echo json_encode(getCartResponse($conn));
        exit;
    }
}

// Halaman normal (non-AJAX) memuat header
include '../includes/header.php';
?>

<style>
    @font-face {
        font-family: 'eFootball-Stencil';
        src: url('../assets/font/eFootballStencil-Regular.ttf');
    }

    @font-face {
        font-family: 'eFootball-Bold';
        src: url('../assets/font/eFootballSans-Bold.ttf');
    }

    @font-face {
        font-family: 'eFootball-Regular';
        src: url('../assets/font/eFootballSans-Regular.ttf');
    }

    body {
        background-image: url(../assets/img/bgdark.png);
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
        background-attachment: fixed;
        scrollbar-width: none;
        -ms-overflow-style: none;
    }

    .card-transaksi {
        background: rgba(13, 13, 97, 0.95);
        border: 3px solid rgb(224, 224, 26);
        border-radius: 12px;
        padding: 1.5rem;
        margin-bottom: 1rem;
    }

    .card-title {
        font-family: "eFootball-Stencil", sans-serif;
        color: rgb(224, 224, 26);
        font-size: 1.5rem;
        margin-bottom: 1.5rem;
        padding-bottom: 0.5rem;
        border-bottom: 2px solid rgb(224, 224, 26);
    }

    .form-label {
        color: rgb(224, 224, 26);
        font-family: "eFootball-Regular", sans-serif;
        font-weight: bold;
    }

    .form-control, .form-select {
        background-color: rgba(13, 13, 97, 0.8);
        border: 2px solid rgb(224, 224, 26);
        color: rgb(224, 224, 26);
        border-radius: 8px;
    }

    .form-control:focus, .form-select:focus {
        background-color: rgba(13, 13, 97, 0.9);
        border-color: rgb(224, 224, 26);
        color: rgb(224, 224, 26);
        box-shadow: 0 0 0 0.25rem rgba(224, 224, 26, 0.25);
    }

    .form-control::placeholder {
        color: rgba(224, 224, 26, 0.5);
    }

    .form-select option {
        background-color: rgb(13, 13, 97);
        color: rgb(224, 224, 26);
        padding: 0.5rem;
    }

    .table {
        margin-bottom: 0;
        color: rgb(224, 224, 26);
    }

    .table th {
        background-color: rgb(224, 224, 26);
        color: rgb(13, 13, 97);
        border-bottom: 2px solid rgb(224, 224, 26);
        font-weight: bold;
    }

    .table td {
        background-color: rgb(13, 13, 97) !important;
        color: rgb(224, 224, 26) !important;
        border-bottom: 2px solid rgb(224, 224, 26);
        vertical-align: middle;
    }

    .table tr:hover td {
        background-color: rgb(0, 7, 102) !important;
        color: #fff !important;
    }

    .btn {
        border: none;
        border-radius: 8px;
        font-weight: bold;
        transition: all 0.3s ease;
        font-family: "eFootball-Bold", sans-serif;
    }

    .btn:hover {
        transform: translateY(-2px);
    }

    .btn-primary {
        background-color: rgb(224, 224, 26);
        color: rgb(13, 13, 97);
    }

    .btn-primary:hover {
        background-color: rgb(224, 224, 26);
        color: rgb(13, 13, 97);
        opacity: 0.9;
    }

    .btn-warning {
        background-color: rgb(224, 224, 26);
        color: rgb(13, 13, 97);
    }

    .btn-warning:hover {
        background-color: rgb(224, 224, 26);
        color: rgb(13, 13, 97);
        opacity: 0.9;
    }

    .btn-danger {
        background-color: #dc3545;
        color: #fff;
    }

    .btn-danger:hover {
        background-color: #dc3545;
        color: #fff;
        opacity: 0.9;
    }

    .btn-success {
        background-color: rgb(224, 224, 26);
        color: rgb(13, 13, 97);
    }

    .btn-success:hover {
        background-color: rgb(224, 224, 26);
        color: rgb(13, 13, 97);
        opacity: 0.9;
    }

    .table-secondary {
        background-color: rgba(224, 224, 26, 0.1) !important;
    }

    .table-secondary td {
        color: rgb(224, 224, 26) !important;
        font-weight: bold;
    }

    .main {
        padding-top: 0.5rem;
    }

    .container {
        padding-top: 0;
    }

    .mb-4 {
        margin-bottom: 1rem !important;
    }

    .mb-3 {
        margin-bottom: 0.75rem !important;
    }

    .mt-3 {
        margin-top: 0.75rem !important;
    }

    .mt-4 {
        margin-top: 1rem !important;
    }

    /* Modal Styling */
    .modal-content {
        background: rgba(13, 13, 97, 0.95);
        border: 3px solid rgb(224, 224, 26);
    }

    .modal-header {
        border-bottom: 2px solid rgb(224, 224, 26);
    }

    .btn-close-white {
        filter: invert(1) grayscale(100%) brightness(200%);
    }

    /* Table Improvements */
    .table {
        font-size: 0.9rem;
    }

    .table td {
        padding: 0.5rem;
    }

    /* Badge for Cart Items */
    .cart-badge {
        background: rgb(224, 224, 26);
        color: rgb(13, 13, 97);
        padding: 0.25rem 0.5rem;
        border-radius: 50%;
        font-size: 0.8rem;
        margin-left: 0.5rem;
    }

    /* Payment Section */
    .payment-section {
        background: rgba(13, 13, 97, 0.8);
        border-radius: 8px;
        padding: 1rem;
    }

    .total-amount {
        font-size: 1.2rem;
        font-weight: bold;
        color: rgb(224, 224, 26);
    }

    /* Smooth Transitions */
    .modal.fade .modal-dialog {
        transition: transform 0.3s ease-out;
    }

    .modal.show .modal-dialog {
        transform: none;
    }

    /* Tambahkan di bagian CSS yang ada */
    .btn-loading {
        position: relative;
        pointer-events: none;
    }

    .btn-loading .spinner-border {
        width: 1rem;
        height: 1rem;
        margin-right: 0.5rem;
    }

    .modal-backdrop.show {
        opacity: 0.7;
    }

    .modal-content {
        box-shadow: 0 0 20px rgba(0,0,0,0.3);
    }

    /* Tambahkan atau update CSS berikut */
    .input-group-text {
        background-color: rgba(13, 13, 97, 0.8) !important;
        border-color: rgb(224, 224, 26) !important;
        color: rgb(224, 224, 26) !important;
    }

    .form-control {
        background-color: rgba(13, 13, 97, 0.8) !important;
        border-color: rgb(224, 224, 26) !important;
        color: rgb(224, 224, 26) !important;
    }

    .form-control:focus {
        background-color: rgba(13, 13, 97, 0.9) !important;
        border-color: rgb(224, 224, 26) !important;
        box-shadow: 0 0 0 0.25rem rgba(224, 224, 26, 0.25) !important;
    }

    .form-control::placeholder {
        color: rgba(224, 224, 26, 0.5) !important;
    }

    /* Khusus untuk input readonly */
    .form-control[readonly] {
        background-color: rgba(13, 13, 97, 0.8) !important;
        border-color: rgb(224, 224, 26) !important;
        color: rgb(224, 224, 26) !important;
    }
</style>

<div class="main">
    <div class="container-fluid px-4">
        <div class="row">
            <!-- Kolom Kiri: Cari & Grid Produk -->
            <div class="col-lg-7 mb-4">
                <div class="card-transaksi">
                    <div class="card-title">Daftar Menu Produk</div>
                    
                    <!-- Search Input -->
                    <div class="mb-3">
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                            <input type="text" id="searchProduk" class="form-control" placeholder="Cari nama menu..." oninput="filterProduk()">
                        </div>
                    </div>
                    
                    <!-- Category Tabs -->
                    <div class="mb-4" id="kategoriTabs">
                        <button type="button" class="btn btn-warning active-filter me-2 mb-2" onclick="filterCategory('semua', this)">Semua</button>
                        <?php
                        $cat_query = mysqli_query($conn, "SELECT DISTINCT kategori FROM produk ORDER BY kategori");
                        while ($c = mysqli_fetch_assoc($cat_query)):
                            $cat = $c['kategori'];
                        ?>
                            <button type="button" class="btn btn-outline-warning text-white me-2 mb-2" onclick="filterCategory('<?= htmlspecialchars($cat) ?>', this)"><?= htmlspecialchars($cat) ?></button>
                        <?php endwhile; ?>
                    </div>
                    
                    <!-- Grid Produk (Scrollable) -->
                    <div class="row g-3" style="max-height: 600px; overflow-y: auto; scrollbar-width: thin;">
                        <?php
                        $produk_query = mysqli_query($conn, "SELECT * FROM produk ORDER BY nama_produk");
                        while ($p = mysqli_fetch_assoc($produk_query)):
                        ?>
                            <div class="col-md-6 col-xl-4 product-card-item" data-nama="<?= strtolower(htmlspecialchars($p['nama_produk'])) ?>" data-kategori="<?= htmlspecialchars($p['kategori']) ?>">
                                <div class="card h-100" style="background: rgba(13, 13, 97, 0.6); border: 2px solid rgb(224, 224, 26); border-radius: 12px; color: #fff;">
                                    <div class="card-body d-flex flex-column justify-content-between p-3">
                                        <div>
                                            <span class="badge bg-warning text-dark mb-2"><?= htmlspecialchars($p['kategori']) ?></span>
                                            <h5 style="font-family: 'eFootball-Bold', sans-serif; color: #fff; font-size: 1rem; margin-bottom: 0.5rem;"><?= htmlspecialchars($p['nama_produk']) ?></h5>
                                        </div>
                                        
                                        <div class="mt-3">
                                            <?php
                                            $is_drink = in_array(strtolower($p['kategori']), ['kopi', 'teh', 'minuman']);
                                            
                                            if ($is_drink) {
                                                $show_hot = ($p['harga_hot'] !== null && $p['harga_hot'] > 0);
                                                $show_ice = ($p['harga_ice'] !== null && $p['harga_ice'] > 0);
                                                
                                                if ($show_hot) {
                                                    $hot_stock = getProductStockStatus($conn, $p['id_produk'], 'hot');
                                                    $hot_btn_class = 'btn-outline-warning';
                                                    $hot_badge = '';
                                                    $hot_disabled = '';
                                                    if ($hot_stock['status'] === 'habis') {
                                                        $hot_btn_class = 'btn-secondary text-muted';
                                                        $hot_badge = '<span class="badge bg-danger text-white mb-1 d-block">Habis</span>';
                                                        $hot_disabled = 'disabled';
                                                    } elseif ($hot_stock['status'] === 'terbatas') {
                                                        $hot_badge = '<span class="badge bg-warning text-dark mb-1 d-block" title="' . $hot_stock['reason'] . '">Stok Terbatas</span>';
                                                    }
                                                ?>
                                                    <button type="button" class="btn btn-sm <?= $hot_btn_class ?> w-100 mb-2 py-2" <?= $hot_disabled ?> onclick="addToCart('<?= $p['id_produk'] ?>', 'hot')">
                                                        <?= $hot_badge ?>
                                                        <i class="bi bi-fire text-danger me-1"></i> Hot (Rp<?= number_format($p['harga_hot'], 0, ',', '.') ?>)
                                                    </button>
                                                <?php
                                                }
                                                
                                                if ($show_ice) {
                                                    $ice_stock = getProductStockStatus($conn, $p['id_produk'], 'ice');
                                                    $ice_btn_class = 'btn-outline-info text-info';
                                                    $ice_badge = '';
                                                    $ice_disabled = '';
                                                    if ($ice_stock['status'] === 'habis') {
                                                        $ice_btn_class = 'btn-secondary text-muted';
                                                        $ice_badge = '<span class="badge bg-danger text-white mb-1 d-block">Habis</span>';
                                                        $ice_disabled = 'disabled';
                                                    } elseif ($ice_stock['status'] === 'terbatas') {
                                                        $ice_badge = '<span class="badge bg-warning text-dark mb-1 d-block" title="' . $ice_stock['reason'] . '">Stok Terbatas</span>';
                                                    }
                                                ?>
                                                    <button type="button" class="btn btn-sm <?= $ice_btn_class ?> w-100 py-2" <?= $ice_disabled ?> onclick="addToCart('<?= $p['id_produk'] ?>', 'ice')">
                                                        <?= $ice_badge ?>
                                                        <i class="bi bi-snow2 text-info me-1"></i> Ice (Rp<?= number_format($p['harga_ice'], 0, ',', '.') ?>)
                                                    </button>
                                                <?php
                                                }
                                            } else {
                                                // Makanan / Snack: Tampilkan tombol beli biasa tanpa label Hot/Ice
                                                $harga = $p['harga_ice'] ?? $p['harga_hot'] ?? 0;
                                                $tipe = ($p['harga_ice'] !== null && $p['harga_ice'] > 0) ? 'ice' : 'hot';
                                                $stock = getProductStockStatus($conn, $p['id_produk'], $tipe);
                                                $btn_class = 'btn-outline-warning';
                                                $badge = '';
                                                $disabled = '';
                                                if ($stock['status'] === 'habis') {
                                                    $btn_class = 'btn-secondary text-muted';
                                                    $badge = '<span class="badge bg-danger text-white mb-1 d-block">Habis</span>';
                                                    $disabled = 'disabled';
                                                } elseif ($stock['status'] === 'terbatas') {
                                                    $badge = '<span class="badge bg-warning text-dark mb-1 d-block" title="' . $stock['reason'] . '">Stok Terbatas</span>';
                                                }
                                            ?>
                                                <button type="button" class="btn btn-sm <?= $btn_class ?> w-100 py-2" <?= $disabled ?> onclick="addToCart('<?= $p['id_produk'] ?>', '<?= $tipe ?>')">
                                                    <?= $badge ?>
                                                    <i class="bi bi-cart-plus-fill me-1"></i> Tambah (Rp<?= number_format($harga, 0, ',', '.') ?>)
                                                </button>
                                            <?php
                                            }
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
            
            <!-- Kolom Kanan: Keranjang & Pembayaran -->
            <div class="col-lg-5">
                <!-- Keranjang Belanja -->
                <div class="card-transaksi mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="card-title mb-0">Keranjang Belanja</div>
                        <button type="button" onclick="resetCart()" class="btn btn-warning">
                            <i class="bi bi-x-circle-fill me-2"></i>Reset
                        </button>
                    </div>
                    
                    <div class="table-responsive" style="max-height: 250px; overflow-y: auto;">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Nama Produk</th>
                                    <th>Harga</th>
                                    <th>Jumlah</th>
                                    <th>Subtotal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="cartTableBody">
                                <?= getCartResponse($conn)['cart_html'] ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Pembayaran -->
                <div class="card-transaksi">
                    <div class="card-title">Pembayaran</div>
                    <form method="post" action="simpan_transaksi.php" class="row g-3" id="paymentForm">
                        <input type="hidden" name="total" id="total_kotor_input" value="<?= getCartResponse($conn)['total'] ?>">
                        <div class="col-md-6">
                            <label for="id_pelanggan" class="form-label">Pelanggan (CRM)</label>
                            <select name="id_pelanggan" id="id_pelanggan" class="form-select">
                                <option value="">-- Umum (Non-Member) --</option>
                                <?php
                                $pelangganQuery = mysqli_query($conn, "SELECT * FROM pelanggan ORDER BY nama_pelanggan ASC");
                                while ($p = mysqli_fetch_assoc($pelangganQuery)) :
                                ?>
                                    <option value="<?= $p['id_pelanggan'] ?>"><?= htmlspecialchars($p['nama_pelanggan']) ?> (Poin: <?= $p['poin_loyalty'] ?>)</option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="metode_bayar" class="form-label">Metode Pembayaran</label>
                            <select name="metode_bayar" id="metode_bayar" class="form-select">
                                <option value="cash">Cash</option>
                                <option value="qris">QRIS</option>
                                <option value="transfer">Transfer Bank</option>
                                <option value="debit">Debit Card</option>
                                <option value="kredit">Credit Card</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="diskon" class="form-label">Diskon (Rp)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-warning text-warning">Rp</span>
                                <input type="number" name="diskon" id="diskon" class="form-control" oninput="hitungTotalAkhir()" value="0" min="0">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="grand_total" class="form-label">Grand Total</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-warning text-warning">Rp</span>
                                <input type="text" id="grand_total_display" class="form-control" readonly value="Rp<?= number_format(getCartResponse($conn)['total'], 0, ',', '.') ?>">
                                <input type="hidden" name="grand_total" id="grand_total" value="<?= getCartResponse($conn)['total'] ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="dibayar" class="form-label">Dibayar</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-warning text-warning">Rp</span>
                                <input type="number" name="dibayar" id="dibayar" class="form-control" required oninput="hitungTotalAkhir()" min="0">
                            </div>
                        </div>
                        
                        <!-- Nominal Cepat Container -->
                        <div class="col-md-12">
                            <label class="form-label d-block text-warning" style="font-family: eFootball-Regular;">Nominal Cepat</label>
                            <div id="nominalCepatContainer" class="d-flex flex-wrap">
                                <!-- Rendered dynamically by JS -->
                            </div>
                        </div>
                        
                        <div class="col-md-12">
                            <label for="kembalian" class="form-label">Kembalian</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-warning text-warning">Rp</span>
                                <input type="text" id="kembalian_display" class="form-control" readonly>
                                <input type="hidden" name="kembalian" id="kembalian">
                            </div>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-success w-100" id="submitBtn">
                                <i class="bi bi-check-circle-fill me-2"></i>Simpan & Cetak
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Inisialisasi awal nominal cepat
    document.addEventListener('DOMContentLoaded', function() {
        hitungTotalAkhir();
    });

    // Client-side category filtering & search
    function filterCategory(cat, btn) {
        // Update active class on buttons
        const buttons = document.querySelectorAll('#kategoriTabs button');
        buttons.forEach(b => {
            b.classList.remove('active-filter', 'btn-warning');
            b.classList.add('btn-outline-warning', 'text-white');
        });
        btn.classList.add('active-filter', 'btn-warning');
        btn.classList.remove('btn-outline-warning', 'text-white');
        
        // Filter product cards
        const cards = document.querySelectorAll('.product-card-item');
        const searchVal = document.getElementById('searchProduk').value.toLowerCase().trim();
        
        cards.forEach(card => {
            const cardCat = card.getAttribute('data-kategori');
            const cardName = card.getAttribute('data-nama');
            
            const matchesCat = (cat === 'semua' || cardCat === cat);
            const matchesSearch = (searchVal === '' || cardName.includes(searchVal));
            
            if (matchesCat && matchesSearch) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    }

    function filterProduk() {
        const activeBtn = document.querySelector('#kategoriTabs .active-filter');
        const activeCat = activeBtn ? activeBtn.textContent.trim() : 'Semua';
        const catParam = activeCat === 'Semua' ? 'semua' : activeCat;
        filterCategory(catParam, activeBtn);
    }

    // Helper to process AJAX updates to cart
    function handleCartResponse(data) {
        if (data.status === 'success') {
            document.getElementById('cartTableBody').innerHTML = data.cart_html;
            document.getElementById('total_kotor_input').value = data.total;
            hitungTotalAkhir();
        } else {
            alert(data.message || 'Terjadi kesalahan sistem.');
        }
    }

    // AJAX: Tambah ke Keranjang
    function addToCart(id_produk, tipe) {
        const formData = new FormData();
        formData.append('tambah', '1');
        formData.append('id_produk', id_produk);
        formData.append('tipe', tipe);
        formData.append('jumlah', '1');

        fetch('transaksi.php?ajax=1', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(handleCartResponse)
        .catch(err => {
            console.error(err);
            alert('Gagal menambahkan produk ke keranjang.');
        });
    }

    // AJAX: Update Qty (Stepper)
    function changeQty(index, delta) {
        // Cek jika kuantitas akan menjadi 0 atau kurang
        const qtySpan = document.getElementById('qty-' + index);
        const currentQty = parseInt(qtySpan ? qtySpan.textContent : 1);
        if (currentQty + delta <= 0) {
            if (!confirm('Hapus item ini dari keranjang?')) {
                return;
            }
        }

        const formData = new FormData();
        formData.append('update_qty', '1');
        formData.append('index', index);
        formData.append('delta', delta);

        fetch('transaksi.php?ajax=1', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(handleCartResponse)
        .catch(err => {
            console.error(err);
            alert('Gagal mengubah kuantitas.');
        });
    }

    // AJAX: Hapus Item
    function deleteItem(index) {
        if (!confirm('Apakah Anda yakin ingin menghapus item ini?')) {
            return;
        }

        const formData = new FormData();
        formData.append('hapus', '1');
        formData.append('index', index);

        fetch('transaksi.php?ajax=1', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(handleCartResponse)
        .catch(err => {
            console.error(err);
            alert('Gagal menghapus item.');
        });
    }

    // AJAX: Reset Keranjang
    function resetCart() {
        if (!confirm('Apakah Anda yakin ingin mengosongkan keranjang?')) {
            return;
        }

        const formData = new FormData();
        formData.append('reset', '1');

        fetch('transaksi.php?ajax=1', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(handleCartResponse)
        .catch(err => {
            console.error(err);
            alert('Gagal mengosongkan keranjang.');
        });
    }

    // Perhitungan Total, Diskon, Kembalian, dan Nominal Cepat
    function hitungTotalAkhir() {
        const total = parseFloat(document.getElementById('total_kotor_input').value) || 0;
        const diskon = parseFloat(document.getElementById('diskon').value) || 0;
        const grandTotal = Math.max(0, total - diskon);
        const dibayarInput = document.getElementById('dibayar');
        const dibayar = parseFloat(dibayarInput.value) || 0;
        const kembalian = dibayar - grandTotal;
        
        document.getElementById('grand_total').value = grandTotal;
        document.getElementById('grand_total_display').value = 'Rp' + new Intl.NumberFormat('id-ID').format(grandTotal);
        
        document.getElementById('kembalian').value = kembalian;
        document.getElementById('kembalian_display').value = 'Rp' + new Intl.NumberFormat('id-ID').format(kembalian);
        
        // Update Nominal Cepat
        updateNominalCepatButtons(grandTotal);
        
        // Update button state
        const submitBtn = document.getElementById('submitBtn');
        if (dibayar < grandTotal || grandTotal <= 0) {
            submitBtn.disabled = true;
            submitBtn.title = grandTotal <= 0 ? 'Keranjang masih kosong' : 'Pembayaran tidak mencukupi';
        } else {
            submitBtn.disabled = false;
            submitBtn.title = '';
        }
    }

    // Generate dan Render tombol nominal cepat dinamis
    function updateNominalCepatButtons(grandTotal) {
        const container = document.getElementById('nominalCepatContainer');
        if (!container) return;
        
        container.innerHTML = '';
        
        if (grandTotal <= 0) {
            container.innerHTML = '<span class="text-muted fs-7">Masukkan item ke keranjang untuk menampilkan nominal cepat.</span>';
            return;
        }
        
        // Uang Pas
        addNominalButton(container, 'Uang Pas', grandTotal);
        
        // Pecahan umum
        const nominals = [10000, 20000, 50000, 100000, 150000, 200000];
        
        // Pembulatan 50rb terdekat
        const round50 = Math.ceil(grandTotal / 50000) * 50000;
        if (!nominals.includes(round50) && round50 > grandTotal) {
            nominals.push(round50);
        }
        
        // Pembulatan 100rb terdekat
        const round100 = Math.ceil(grandTotal / 100000) * 100000;
        if (!nominals.includes(round100) && round100 > grandTotal) {
            nominals.push(round100);
        }
        
        // Filter nominal yang >= grandTotal, unik, urutkan, ambil 4 teratas
        const uniqueNominals = [...new Set(nominals)]
            .filter(n => n > grandTotal)
            .sort((a, b) => a - b)
            .slice(0, 4);
            
        uniqueNominals.forEach(val => {
            addNominalButton(container, 'Rp' + new Intl.NumberFormat('id-ID').format(val), val);
        });
    }

    function addNominalButton(container, label, value) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn btn-outline-warning btn-sm me-2 mb-2 px-3 py-1';
        btn.style.fontFamily = 'eFootball-Regular';
        btn.textContent = label;
        btn.onclick = function() {
            document.getElementById('dibayar').value = value;
            hitungTotalAkhir();
        };
        container.appendChild(btn);
    }

    // Submit form POS
    document.getElementById('paymentForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const total = parseFloat(document.getElementById('total_kotor_input').value) || 0;
        const diskon = parseFloat(document.getElementById('diskon').value) || 0;
        const grandTotal = Math.max(0, total - diskon);
        const dibayar = parseFloat(document.getElementById('dibayar').value) || 0;
        
        if (grandTotal <= 0) {
            alert('Keranjang belanja masih kosong!');
            return false;
        }
        
        if (dibayar < grandTotal) {
            alert('Pembayaran tidak mencukupi!');
            return false;
        }
        
        // Disable submit button
        const submitBtn = document.getElementById('submitBtn');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Memproses...';
        
        const formData = new FormData(this);
        formData.append('bayar', '1');
        
        fetch('simpan_transaksi.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                return response.text().then(text => { throw new Error('Response error: ' + text) });
            }
            return response.json();
        })
        .then(data => {
            if (data.status === 'success') {
                if (data.id_transaksi) {
                    window.open('cetak_struk.php?id=' + encodeURIComponent(data.id_transaksi), '_blank');
                    // Reset POS ke kondisi awal
                    resetCartAJAXSilent();
                } else {
                    alert('Transaksi disimpan, namun ID Transaksi tidak diterima.');
                }
            } else {
                alert('Gagal menyimpan transaksi:\n' + (data.message || 'Pesan error tidak tersedia.'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan jaringan atau server: ' + error.message);
        })
        .finally(() => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="bi bi-check-circle-fill me-2"></i>Simpan & Cetak';
        });
    });

    // Reset keranjang tanpa dialog konfirmasi setelah sukses checkout
    function resetCartAJAXSilent() {
        const formData = new FormData();
        formData.append('reset', '1');

        fetch('transaksi.php?ajax=1', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                document.getElementById('cartTableBody').innerHTML = data.cart_html;
                document.getElementById('total_kotor_input').value = '0';
                document.getElementById('diskon').value = '0';
                document.getElementById('dibayar').value = '';
                hitungTotalAkhir();
            }
        });
    }
</script>

<?php include '../includes/footer.php'; ?>