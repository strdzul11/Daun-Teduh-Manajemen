<?php
include '../includes/header.php';

$laporan = isset($_GET['laporan']) ? $_GET['laporan'] : 'transaksi';
$from = isset($_GET['from']) ? $_GET['from'] : '';
$to = isset($_GET['to']) ? $_GET['to'] : '';

// Validasi jenis laporan
$jenis_laporan = ['transaksi', 'penjualan_detail', 'penjualan_produk'];
if (!in_array($laporan, $jenis_laporan)) {
    $laporan = 'transaksi';
}
?>
<style>
    select.form-select {
        background-color: rgb(13, 13, 97);
        /* navy */
        color: rgb(224, 224, 26);
        /* kuning */
        font-family: 'eFootball-Regular';
        border: 3px solid rgb(224, 224, 26);
        padding: 0.5rem 1rem;
        border-radius: 0.5rem;
        transition: all 0.3s ease;
        box-shadow: none;
        width: 15rem;
        margin-top: -1rem;
    }

    select.form-select:focus {
        outline: none;
        background-color: rgb(3, 3, 120);
        border-color: rgb(255, 255, 100);
        color: #fff;
        box-shadow: 0 0 10px rgba(224, 224, 26, 0.5);
    }

    label.form-label {
        font-family: 'eFootball-Bold';
        color: rgb(224, 224, 26);
        margin-bottom: 0.5rem;
        display: block;
    }
</style>
<!-- <link rel="stylesheet" href="../assets/css/style.css"> -->
<div class="container mt-3">
    <form method="get" class="menu-grid d-flex flex-column mb-3">
        <label for="laporan" class="form-label">Pilih Jenis Laporan:</label>
        <select name="laporan" class="form-select" id="laporan" onchange="this.form.submit()">
            <option value="transaksi" <?= $laporan == 'transaksi' ? 'selected' : '' ?>>Laporan Transaksi</option>
            <option value="penjualan_detail" <?= $laporan == 'penjualan_detail' ? 'selected' : '' ?>>Laporan Penjualan Detail</option>
            <option value="penjualan_produk" <?= $laporan == 'penjualan_produk' ? 'selected' : '' ?>>Laporan Penjualan per Produk</option>
        </select>
    </form>

    <div class="content-area">
        <?php
        if ($laporan == 'transaksi') {
            include 'laporan_transaksi.php';
        } elseif ($laporan == 'penjualan_detail') {
            include 'laporan_detail_transaksi.php';
        } elseif ($laporan == 'penjualan_produk') {
            include 'laporan_penjualan_produk.php';
        }
        ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>