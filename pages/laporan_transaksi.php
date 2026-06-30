<?php
include '../includes/config.php';
include_once '../includes/header.php';

$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');

// Konfigurasi pagination
$limit = 15; // data per halaman
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Hitung total records
$total_query = mysqli_query($conn, "
    SELECT COUNT(*) as total FROM transaksi 
    WHERE DATE(tanggal) BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
");
$total_records = mysqli_fetch_assoc($total_query)['total'] ?? 0;
$total_pages = ceil($total_records / $limit);

// Hitung total bersih pendapatan untuk seluruh periode (bukan hanya halaman aktif)
$sum_query = mysqli_query($conn, "
    SELECT SUM(grand_total) as total_bersih FROM transaksi 
    WHERE DATE(tanggal) BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
");
$total_pendapatan = mysqli_fetch_assoc($sum_query)['total_bersih'] ?? 0;

// Ambil data halaman aktif
$query = mysqli_query($conn, "
    SELECT * FROM transaksi 
    WHERE DATE(tanggal) BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
    ORDER BY tanggal DESC
    LIMIT $limit OFFSET $offset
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

    .total-row {
        background-color: #000 !important;
    }

    .total-row td {
        background-color: #000 !important;
        color: #fff !important;
        border-color: rgb(224, 224, 26) !important;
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

    /* Style Pagination Tema Navy-Yellow */
    .pagination .page-link {
        background-color: rgb(13, 13, 97) !important;
        color: rgb(224, 224, 26) !important;
        border: 2px solid rgb(224, 224, 26) !important;
        font-family: eFootball-Regular;
    }
    .pagination .page-item.active .page-link {
        background-color: rgb(224, 224, 26) !important;
        color: rgb(13, 13, 97) !important;
        border-color: rgb(224, 224, 26) !important;
    }
    .pagination .page-link:hover {
        background-color: rgb(0, 7, 102) !important;
        color: #fff !important;
    }
</style>
<div class="container">
    <h2 class="mb-4">Laporan Transaksi</h2>

    <form method="get" action="laporan.php" class="mb-4 d-flex gap-3 align-items-end flex-wrap">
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
        </div>
        <div>
            <a href="cetak_laporan.php?tanggal_awal=<?= $tanggal_awal ?>&tanggal_akhir=<?= $tanggal_akhir ?>" target="_blank" class="btn btn-secondary">
                Cetak
            </a>
            <a href="ekspor_laporan.php?tanggal_awal=<?= $tanggal_awal ?>&tanggal_akhir=<?= $tanggal_akhir ?>&laporan=transaksi" class="btn btn-success ms-2">
                <i class="bi bi-file-earmark-excel-fill me-1"></i>Ekspor Excel (CSV)
            </a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-sm table-hover text-center">
            <thead class="table-dark text-center">
                <tr>
                    <th>ID Transaksi</th>
                    <th>Tanggal</th>
                    <th>Total</th>
                    <th>Diskon</th>
                    <th>Grand Total</th>
                    <th>Metode</th>
                    <th>Dibayar</th>
                    <th>Kembalian</th>
                </tr>
            </thead>
            <tbody>
                <?php
                while ($row = mysqli_fetch_assoc($query)) :
                ?>
                    <tr>
                        <td><?= $row['id_transaksi'] ?></td>
                        <td><?= date('d-m-Y | H:i:s', strtotime($row['tanggal'])) ?></td>
                        <td>Rp<?= number_format($row['total'], 0, ',', '.') ?></td>
                        <td>Rp<?= number_format($row['diskon'], 0, ',', '.') ?></td>
                        <td class="text-warning"><strong>Rp<?= number_format($row['grand_total'], 0, ',', '.') ?></strong></td>
                        <td><span class="badge bg-secondary"><?= strtoupper($row['metode_bayar']) ?></span></td>
                        <td>Rp<?= number_format($row['dibayar'], 0, ',', '.') ?></td>
                        <td>Rp<?= number_format($row['kembalian'], 0, ',', '.') ?></td>
                    </tr>
                <?php endwhile; ?>
                <tr class="total-row">
                    <td colspan="4">Total Bersih Pendapatan</td>
                    <td class="text-warning"><strong>Rp<?= number_format($total_pendapatan, 0, ',', '.') ?></strong></td>
                    <td colspan="3"></td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Navigasi Pagination -->
    <?php if ($total_pages > 1): ?>
        <nav aria-label="Page navigation" class="mt-4">
            <ul class="pagination justify-content-center">
                <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?laporan=transaksi&tanggal_awal=<?= $tanggal_awal ?>&tanggal_akhir=<?= $tanggal_akhir ?>&page=1" aria-label="First">
                            <span aria-hidden="true">&laquo;&laquo; First</span>
                        </a>
                    </li>
                    <li class="page-item">
                        <a class="page-link" href="?laporan=transaksi&tanggal_awal=<?= $tanggal_awal ?>&tanggal_akhir=<?= $tanggal_akhir ?>&page=<?= $page - 1 ?>" aria-label="Previous">
                            <span aria-hidden="true">&laquo; Prev</span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php
                // Tampilkan halaman di sekitar halaman aktif (maksimal 5 tombol)
                $start_page = max(1, $page - 2);
                $end_page = min($total_pages, $page + 2);
                for ($i = $start_page; $i <= $end_page; $i++):
                ?>
                    <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                        <a class="page-link" href="?laporan=transaksi&tanggal_awal=<?= $tanggal_awal ?>&tanggal_akhir=<?= $tanggal_akhir ?>&page=<?= $i ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?laporan=transaksi&tanggal_awal=<?= $tanggal_awal ?>&tanggal_akhir=<?= $tanggal_akhir ?>&page=<?= $page + 1 ?>" aria-label="Next">
                            <span aria-hidden="true">Next &raquo;</span>
                        </a>
                    </li>
                    <li class="page-item">
                        <a class="page-link" href="?laporan=transaksi&tanggal_awal=<?= $tanggal_awal ?>&tanggal_akhir=<?= $tanggal_akhir ?>&page=<?= $total_pages ?>" aria-label="Last">
                            <span aria-hidden="true">Last &raquo;&raquo;</span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>