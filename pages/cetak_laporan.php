<?php
include '../includes/config.php';

$tanggal_awal = $_GET['tanggal_awal'];
$tanggal_akhir = $_GET['tanggal_akhir'];

$query = mysqli_query($conn, "
    SELECT * FROM transaksi 
    WHERE DATE(tanggal) BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
    ORDER BY tanggal DESC
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Cetak Laporan Transaksi</title>
    <style>
        body { font-family: monospace; font-size: 14px; padding: 20px; }
        h2, p { text-align: center; margin: 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #000; padding: 6px; text-align: left; }
    </style>
</head>
<body onload="window.print()">
    <h2>Kafe Daun Teduh</h2>
    <p>Laporan Transaksi</p>
    <p><?= date('d-m-Y', strtotime($tanggal_awal)) ?> s/d <?= date('d-m-Y', strtotime($tanggal_akhir)) ?></p>

    <table>
        <thead>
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
            $grand_total = 0;
            while ($row = mysqli_fetch_assoc($query)) :
                $grand_total += $row['grand_total'];
            ?>
            <tr>
                <td><?= $row['id_transaksi'] ?></td>
                <td><?= date('d-m-Y H:i', strtotime($row['tanggal'])) ?></td>
                <td>Rp<?= number_format($row['total'], 0, ',', '.') ?></td>
                <td>Rp<?= number_format($row['diskon'], 0, ',', '.') ?></td>
                <td>Rp<?= number_format($row['grand_total'], 0, ',', '.') ?></td>
                <td><?= strtoupper($row['metode_bayar']) ?></td>
                <td>Rp<?= number_format($row['dibayar'], 0, ',', '.') ?></td>
                <td>Rp<?= number_format($row['kembalian'], 0, ',', '.') ?></td>
            </tr>
            <?php endwhile; ?>
            <tr>
                <td colspan="4"><strong>Total Bersih Pendapatan</strong></td>
                <td colspan="4"><strong>Rp<?= number_format($grand_total, 0, ',', '.') ?></strong></td>
            </tr>
        </tbody>
    </table>
</body>
</html>
