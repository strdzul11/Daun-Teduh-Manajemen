<?php
include '../includes/config.php';

$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');

$query = mysqli_query($conn, "
    SELECT p.nama_produk, SUM(dt.jumlah) AS total_terjual, SUM(dt.subtotal) AS total_pendapatan
    FROM detail_transaksi dt
    JOIN produk p ON dt.id_produk = p.id_produk
    JOIN transaksi t ON dt.id_transaksi = t.id_transaksi
    WHERE DATE(t.tanggal) BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
    GROUP BY p.id_produk
    ORDER BY total_terjual DESC
");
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
    }

    h2 {
        font-family: eFootball-Stencil;
        color: #fff;
    }

    label,
    a,
    p {
        color: #fff;
        font-family: eFootball-Regular;
    }

    table {
        font-family: eFootball-Regular;
        width: 35rem !important;
    }

    .table th,
    .table td {
        border-left: none !important;
        border-right: none !important;
        border-bottom: 3px solid rgb(224, 224, 26);

    }

    thead.table-dark th {
        background-color: rgb(224, 224, 26);
        color: rgb(13, 13, 97);
        border-top: 2px solid rgb(224, 224, 26);
        border-bottom: 2px solid rgb(224, 224, 26);
    }

    tbody td {
        background-color: rgb(13, 13, 97) !important;
        color: rgb(224, 224, 26) !important;
        border-top: 3px solid rgb(224, 224, 26);
        border-bottom: 3px solid rgb(224, 224, 26);
    }



    tbody tr:hover td {
        background-color: rgb(0, 7, 102) !important;
        color: #fff !important;
        cursor: pointer;
    }

    .btn-tambah {
        background: linear-gradient(to right, #00c6ff, #0072ff);
        color: #fff;
        padding: .5rem;
        text-decoration: none;
        border-radius: .5rem;
        display: inline-block;
    }

    .btn-outline-warning,
    .btn-outline-danger {
        border: none;
        font-size: 1rem;
    }

    .btn-outline-warning {
        color: rgb(224, 224, 26) !important;
    }

    .btn-outline-warning:hover {
        background-color: rgb(224, 224, 26);
        color: rgb(13, 13, 97) !important;
    }

    .btn-outline-danger:hover {
        background-color: #dc3545;
        color: #fff;
    }

    td .btn i {
        pointer-events: none;
    }
</style>
<h2 class="mb-3">Laporan Penjualan per Produk</h2>

<form method="get" action="laporan.php" class="mb-4 d-flex gap-3 align-items-end flex-wrap">
    <input type="hidden" name="laporan" value="penjualan_produk">
    <div>
        <label for="tanggal_awal">Dari:</label>
        <input type="date" id="tanggal_awal" name="tanggal_awal" value="<?= $tanggal_awal ?>" class="form-control">
    </div>
    <div>
        <label for="tanggal_akhir">Sampai:</label>
        <input type="date" id="tanggal_akhir" name="tanggal_akhir" value="<?= $tanggal_akhir ?>" class="form-control">
    </div>
    <div>
        <button type="submit" class="btn btn-primary">Tampilkan</button>
        <a href="ekspor_laporan.php?tanggal_awal=<?= $tanggal_awal ?>&tanggal_akhir=<?= $tanggal_akhir ?>&laporan=penjualan_produk" class="btn btn-success ms-2">
            <i class="bi bi-file-earmark-excel-fill me-1"></i>Ekspor Excel (CSV)
        </a>
    </div>
</form>

<table class="table table-dark text-center table-sm">
    <thead>
        <tr>
            <th>Nama Produk</th>
            <th>Total Terjual</th>
            <th>Total Pendapatan</th>
        </tr>
    </thead>
    <tbody>
        <?php while ($row = mysqli_fetch_assoc($query)) : ?>
            <tr>
                <td><?= $row['nama_produk'] ?></td>
                <td><?= $row['total_terjual'] ?></td>
                <td>Rp<?= number_format($row['total_pendapatan'], 0, ',', '.') ?></td>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>
