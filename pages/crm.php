<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/user_functions.php';
require_once '../includes/access_control.php';

// Cek login dan akses
requireLogin();
checkAccess('crm');

// 1. Query Top Customers
$top_customers_query = "
    SELECT 
        p.id_pelanggan, 
        p.nama_pelanggan, 
        p.no_telp, 
        COUNT(t.id_transaksi) AS jumlah_transaksi, 
        SUM(t.grand_total) AS total_belanja, 
        AVG(t.grand_total) AS rata_rata_belanja, 
        MAX(t.tanggal) AS transaksi_terakhir
    FROM pelanggan p
    JOIN transaksi t ON p.id_pelanggan = t.id_pelanggan
    WHERE t.status = 'berhasil'
    GROUP BY p.id_pelanggan, p.nama_pelanggan, p.no_telp
    ORDER BY total_belanja DESC
    LIMIT 10
";
$top_customers = mysqli_query($conn, $top_customers_query);

// 2. Query RFM Segmentation
$rfm_query = "
    SELECT 
        p.id_pelanggan,
        p.nama_pelanggan,
        DATEDIFF(NOW(), MAX(t.tanggal)) AS recency_hari,
        COUNT(t.id_transaksi) AS frequency,
        SUM(t.grand_total) AS monetary,
        CASE
            WHEN DATEDIFF(NOW(), MAX(t.tanggal)) <= 30 AND COUNT(t.id_transaksi) >= 5 AND SUM(t.grand_total) >= 500000 THEN 'VIP'
            WHEN DATEDIFF(NOW(), MAX(t.tanggal)) <= 60 AND COUNT(t.id_transaksi) >= 3 THEN 'Loyal'
            WHEN DATEDIFF(NOW(), MAX(t.tanggal)) > 90 THEN 'Tidak Aktif'
            ELSE 'Regular'
        END AS segmen_pelanggan
    FROM pelanggan p
    JOIN transaksi t ON p.id_pelanggan = t.id_pelanggan
    WHERE t.status = 'berhasil'
    GROUP BY p.id_pelanggan, p.nama_pelanggan
    ORDER BY monetary DESC
";
$rfm_data = mysqli_query($conn, $rfm_query);

// 3. Query Keminatan Produk
$keminatan_query = "
    SELECT 
        p.nama_pelanggan,
        pr.nama_produk,
        pr.kategori,
        SUM(dt.jumlah) AS total_dipesan,
        COUNT(dt.id_detail) AS frekuensi_pesan,
        SUM(dt.subtotal) AS total_spent_produk
    FROM pelanggan p
    JOIN transaksi t ON p.id_pelanggan = t.id_pelanggan
    JOIN detail_transaksi dt ON t.id_transaksi = dt.id_transaksi
    JOIN produk pr ON dt.id_produk = pr.id_produk
    WHERE t.status = 'berhasil'
    GROUP BY p.id_pelanggan, pr.id_produk
    ORDER BY p.id_pelanggan, total_dipesan DESC
";
$keminatan_data = mysqli_query($conn, $keminatan_query);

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
    }

    h2, h3 {
        font-family: eFootball-Stencil;
        color: #fff;
    }

    .crm-card {
        background: rgba(13, 13, 97, 0.8) !important;
        border: 3px solid rgb(224, 224, 26) !important;
        border-radius: 1rem !important;
        color: #white;
        backdrop-filter: blur(8px);
        margin-bottom: 2rem;
    }

    .crm-card-title {
        font-family: eFootball-Bold;
        color: rgb(224, 224, 26);
        border-bottom: 2px solid rgb(224, 224, 26);
        padding-bottom: 0.5rem;
        margin-bottom: 1rem;
    }

    .table {
        color: #white !important;
        font-family: eFootball-Regular;
    }

    .table th {
        background-color: rgb(13, 13, 97) !important;
        color: rgb(224, 224, 26) !important;
        border-bottom: 3px solid rgb(224, 224, 26) !important;
        text-align: center;
    }

    .table td {
        background-color: transparent !important;
        color: #fff !important;
        border-bottom: 1px solid rgba(224, 224, 26, 0.2) !important;
        vertical-align: middle;
        text-align: center;
    }

    .badge-vip {
        background-color: #ffd700;
        color: #000;
        font-family: eFootball-Bold;
        padding: 0.4rem 0.8rem;
        border-radius: 0.5rem;
    }

    .badge-loyal {
        background-color: #1e90ff;
        color: #fff;
        font-family: eFootball-Bold;
        padding: 0.4rem 0.8rem;
        border-radius: 0.5rem;
    }

    .badge-regular {
        background-color: #2ed573;
        color: #fff;
        font-family: eFootball-Bold;
        padding: 0.4rem 0.8rem;
        border-radius: 0.5rem;
    }

    .badge-inactive {
        background-color: #ff4757;
        color: #fff;
        font-family: eFootball-Bold;
        padding: 0.4rem 0.8rem;
        border-radius: 0.5rem;
    }
</style>

<div class="container-fluid mt-4 px-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Dashboard CRM Pelanggan</h2>
        <span class="text-white font-family-regular">Analisis Segmentasi & Loyalty</span>
    </div>

    <div class="row">
        <!-- 1. Top Customers Card -->
        <div class="col-lg-6">
            <div class="card crm-card p-4">
                <h4 class="crm-card-title"><i class="bi bi-trophy-fill me-2"></i>Top 10 Customers (Total Belanja)</h4>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Pelanggan</th>
                                <th>Transaksi</th>
                                <th>Rata-rata</th>
                                <th>Total Belanja</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($top_customers && mysqli_num_rows($top_customers) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($top_customers)): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($row['nama_pelanggan']) ?></strong><br><small class="text-muted"><?= htmlspecialchars($row['no_telp']) ?></small></td>
                                        <td><?= $row['jumlah_transaksi'] ?>x</td>
                                        <td>Rp<?= number_format($row['rata_rata_belanja'], 0, ',', '.') ?></td>
                                        <td class="text-warning"><strong>Rp<?= number_format($row['total_belanja'], 0, ',', '.') ?></strong></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted">Belum ada data transaksi berhasil.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 2. RFM Segmentation Card -->
        <div class="col-lg-6">
            <div class="card crm-card p-4">
                <h4 class="crm-card-title"><i class="bi bi-pie-chart-fill me-2"></i>Segmentasi Pelanggan (RFM)</h4>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Pelanggan</th>
                                <th>Hari Terakhir</th>
                                <th>Frekuensi</th>
                                <th>Nilai (Monetary)</th>
                                <th>Segmen</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($rfm_data && mysqli_num_rows($rfm_data) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($rfm_data)): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($row['nama_pelanggan']) ?></td>
                                        <td><?= $row['recency_hari'] ?> hari lalu</td>
                                        <td><?= $row['frequency'] ?>x</td>
                                        <td>Rp<?= number_format($row['monetary'], 0, ',', '.') ?></td>
                                        <td>
                                            <?php if ($row['segmen_pelanggan'] === 'VIP'): ?>
                                                <span class="badge badge-vip">VIP</span>
                                            <?php elseif ($row['segmen_pelanggan'] === 'Loyal'): ?>
                                                <span class="badge badge-loyal">Loyal</span>
                                            <?php elseif ($row['segmen_pelanggan'] === 'Tidak Aktif'): ?>
                                                <span class="badge badge-inactive">Tidak Aktif</span>
                                            <?php else: ?>
                                                <span class="badge badge-regular">Regular</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted">Belum ada data transaksi berhasil.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 3. Keminatan Produk Card -->
        <div class="col-12">
            <div class="card crm-card p-4">
                <h4 class="crm-card-title"><i class="bi bi-heart-fill me-2"></i>Keminatan Produk & Kategori per Pelanggan</h4>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Pelanggan</th>
                                <th>Produk Terfavorit</th>
                                <th>Kategori</th>
                                <th>Total Dipesan</th>
                                <th>Frekuensi Pesan</th>
                                <th>Total Nilai Produk</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($keminatan_data && mysqli_num_rows($keminatan_data) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($keminatan_data)): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($row['nama_pelanggan']) ?></strong></td>
                                        <td><?= htmlspecialchars($row['nama_produk']) ?></td>
                                        <td><span class="badge bg-secondary"><?= htmlspecialchars($row['kategori']) ?></span></td>
                                        <td><?= $row['total_dipesan'] ?> porsi</td>
                                        <td><?= $row['frekuensi_pesan'] ?> kali transaksi</td>
                                        <td class="text-warning">Rp<?= number_format($row['total_spent_produk'], 0, ',', '.') ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted">Belum ada data transaksi berhasil.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
