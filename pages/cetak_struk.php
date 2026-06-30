<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/user_functions.php';
require_once '../includes/access_control.php';

// Cek login dan akses
requireLogin();
// Akses untuk cetak struk mungkin perlu disesuaikan
// checkAccess('transaksi'); // Sesuaikan jika perlu

// Pastikan ada parameter ID transaksi
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("ID Transaksi tidak ditemukan.");
}

$id_transaksi = $_GET['id'];

// Ambil data pengaturan kafe
$settings_query = mysqli_query($conn, "SELECT * FROM pengaturan");
$settings = [];
while ($row = mysqli_fetch_assoc($settings_query)) {
    $settings[$row['kunci']] = $row['nilai'];
}
$nama_kafe = $settings['nama_kafe'] ?? 'Kafe Daun Teduh';
$alamat_kafe = $settings['alamat_kafe'] ?? 'Jl. Duren Seribu No. 45, Sawangan, Depok, Jawa Barat';
$telp_kafe = $settings['telp_kafe'] ?? '(021) 123-456';
$pesan_footer = $settings['pesan_footer'] ?? 'TERIMA KASIH';

// Ambil data transaksi (menggunakan relasi kasir dan users baru)
$stmt_transaksi = $conn->prepare("SELECT t.*, u.nama_lengkap as nama_kasir FROM transaksi t LEFT JOIN kasir k ON t.id_kasir = k.id_kasir LEFT JOIN users u ON k.id_user = u.id_user WHERE t.id_transaksi = ?");
if (!$stmt_transaksi) {
    die("Error menyiapkan query transaksi: " . $conn->error);
}
$stmt_transaksi->bind_param("s", $id_transaksi);
$stmt_transaksi->execute();
$result_transaksi = $stmt_transaksi->get_result();
$transaksi = $result_transaksi->fetch_assoc();
$stmt_transaksi->close();

if (!$transaksi) {
    die("Data transaksi tidak ditemukan.");
}

// Ambil detail transaksi
$stmt_detail = $conn->prepare("SELECT dt.*, p.nama_produk FROM detail_transaksi dt JOIN produk p ON dt.id_produk = p.id_produk WHERE dt.id_transaksi = ?");
if (!$stmt_detail) {
    die("Error menyiapkan query detail transaksi: " . $conn->error);
}
$stmt_detail->bind_param("s", $id_transaksi);
$stmt_detail->execute();
$result_detail = $stmt_detail->get_result();
$detail_transaksi = [];
while ($row = $result_detail->fetch_assoc()) {
    $detail_transaksi[] = $row;
}
$stmt_detail->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Transaksi #<?= $transaksi['id_transaksi'] ?></title>
    <style>
        body {
            font-family: 'Consolas', 'Courier New', monospace;
            font-size: 12pt;
            margin: 0;
            padding: 10mm;
        }
        .container {
            width: 80mm;
            margin: 0 auto;
            padding: 2mm 5mm;
            border: 1px dashed #000;
        }
        .header {
            text-align: center;
            margin-bottom: 10mm;
        }

        .thank-you {
            text-align: center;
        }
        .header h3 {
            margin-top: 2mm;
            margin-bottom: 2mm;
        }
         .header p {
            margin: 0;
            font-size: 11pt;
        }

        .header p:last-child {
            margin-top: 2mm;
        }
         .logo {
            width: 50mm;
            height: auto;
            margin-bottom: 10mm;
        }
        .items {
            margin-bottom: 10mm;
        }
        .item-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2mm;
            font-size: 12pt;
        }
        .totals table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10mm;
        }
        .totals td {
            padding: 1mm 0;
            font-size: 12pt;
        }
        .totals td:nth-child(2) {
            text-align: right;
        }
        .total-amount {
            font-size: 16pt;
            font-weight: bold;
        }
        .separator {
            border-top: 1px dashed #000;
            margin: 5mm 0;
        }
        .barcode {
            text-align: center;
            margin-top: 5mm;
        }
        .barcode img {
            width: 50%; /* Adjusted size */
            height: auto;
        }
        @media print {
            body { margin: 0; padding: 0; }
            .container { width: auto; margin: 10mm; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <img src="../assets/img/logo/logodt-black.png" alt="Logo Kafe" class="logo">
            <h3><?= htmlspecialchars($nama_kafe) ?></h3>
            <p class="mb-4"><?= nl2br(htmlspecialchars($alamat_kafe)) ?></p>
            <p>Telp: <?= htmlspecialchars($telp_kafe) ?></p>
        </div>

        <div class="separator"></div>

        <div class="transaction-info" style="margin-bottom: 10mm;">
            <p style="margin: 0;"><strong>Tanggal:</strong> <?= date('d/m/Y H:i:s', strtotime($transaksi['tanggal'])) ?></p>
            <p style="margin: 0;"><strong>Kasir:</strong> <?= $transaksi['nama_kasir'] ?></p>
        </div>

        <div class="items">
            <?php foreach ($detail_transaksi as $item) : ?>
                <div class="item-row">
                    <span><?= $item['jumlah'] ?>x <?= $item['nama_produk'] ?></span>
                    <span>Rp<?= number_format($item['subtotal'], 0, ',', '.') ?></span>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="separator"></div>

        <div class="totals">
            <table>
                <tr>
                    <td>TOTAL:</td>
                    <td>Rp<?= number_format($transaksi['total'], 0, ',', '.') ?></td>
                </tr>
                <?php if ($transaksi['diskon'] > 0): ?>
                <tr>
                    <td>DISKON:</td>
                    <td>-Rp<?= number_format($transaksi['diskon'], 0, ',', '.') ?></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <td>GRAND TOTAL:</td>
                    <td class="total-amount">Rp<?= number_format($transaksi['grand_total'], 0, ',', '.') ?></td>
                </tr>
                <tr>
                    <td>METODE BAYAR:</td>
                    <td><?= strtoupper($transaksi['metode_bayar']) ?></td>
                </tr>
                <tr>
                    <td>BAYAR:</td>
                    <td>Rp<?= number_format($transaksi['dibayar'], 0, ',', '.') ?></td>
                </tr>
                <tr>
                    <td>KEMBALIAN:</td>
                    <td>Rp<?= number_format($transaksi['kembalian'], 0, ',', '.') ?></td>
                </tr>
            </table>
        </div>

        <div class="separator"></div>

        <div class="thank-you">
            <?= htmlspecialchars($pesan_footer) ?>
        </div>

        <div class="separator"></div>

        <div class="barcode">
            <!-- Placeholder for Barcode Image -->
            <img src="https://barcodeapi.org/api/code128/<?= $transaksi['id_transaksi'] ?>" alt="Barcode Transaksi #<?= $transaksi['id_transaksi'] ?>">
        </div>
    </div>

    <script>
        window.onload = function() {
            window.print();
        }
    </script>
</body>
</html> 