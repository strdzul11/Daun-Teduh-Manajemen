<?php
include '../includes/config.php';
session_start(); // tambahkan kalau diperlukan autentikasi

// Generate ID Bahan otomatis (BHN001, BHN002, ...)
$query_id = mysqli_query($conn, "SELECT id_bahan FROM bahan ORDER BY id_bahan DESC LIMIT 1");
$data_id = mysqli_fetch_assoc($query_id);

if ($data_id) {
    $last_id_num = (int) substr($data_id['id_bahan'], 3);
    $next_id_num = $last_id_num + 1;
    $new_id_bahan = 'BHN' . str_pad($next_id_num, 3, '0', STR_PAD_LEFT);
} else {
    $new_id_bahan = 'BHN001';
}

// Proses form (ditaruh sebelum HTML output!)
if (isset($_POST['submit'])) {
    $id_bahan = mysqli_real_escape_string($conn, $_POST['id_bahan']);
    $nama = mysqli_real_escape_string($conn, $_POST['nama_bahan']);
    $stok = (int) $_POST['stok'];
    $satuan = mysqli_real_escape_string($conn, $_POST['satuan']);
    $harga = (int) $_POST['harga'];
    $tanggal_masuk = mysqli_real_escape_string($conn, $_POST['tanggal_masuk']);
    $tanggal_expired = !empty($_POST['tanggal_expired']) ? mysqli_real_escape_string($conn, $_POST['tanggal_expired']) : null;

    $query = "INSERT INTO bahan (id_bahan, nama_bahan, stok, satuan, harga, tanggal_masuk, tanggal_expired)
              VALUES ('$id_bahan', '$nama', $stok, '$satuan', $harga, '$tanggal_masuk', " . ($tanggal_expired ? "'$tanggal_expired'" : "NULL") . ")";

    if (mysqli_query($conn, $query)) {
        header("Location: bahan.php?success=tambah");
        exit;
    } else {
        $error_message = "Gagal menambahkan bahan baru. Error: " . mysqli_error($conn);
    }
}

// setelah semua proses PHP selesai, baru include header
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
        background-image: url(../assets/img/efootball_bgdark.png);
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
        background-attachment: fixed;
    }

    h2, label, p {
        font-family: 'eFootball-Regular';
        color: #fff;
    }

    h2 {
        font-family: 'eFootball-Stencil';
        color: #fff;
    }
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
    }

    select.form-select:focus {
        outline: none;
        background-color: rgb(3, 3, 120);
        border-color: rgb(255, 255, 100);
        color: #fff;
        box-shadow: 0 0 10px rgba(224, 224, 26, 0.5);
    }
    .form-label {
        font-family: 'eFootball-Bold';
        color: rgb(224, 224, 26);
    }

    .form-control {
        background-color: rgb(13, 13, 97);
        color: rgb(224, 224, 26);
        border: 3px solid rgb(224, 224, 26);
        font-family: 'eFootball-Regular';
    }

    .form-control:focus {
        background-color: rgb(3, 3, 120);
        color: white;
        border-color: yellow;
        box-shadow: 0 0 10px rgba(224, 224, 26, 0.5);
    }

    .btn-primary {
        background: linear-gradient(to right, #00c6ff, #0072ff);
        border: none;
        font-family: 'eFootball-Bold';
        color: white;
    }

    .btn-primary:hover {
        background: linear-gradient(to right, #0072ff, #00c6ff);
    }

    .alert-danger {
        font-family: 'eFootball-Regular';
    }
</style>
<div class="container mt-4">
    <h2>Tambah Bahan Baru</h2>

    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger"><?= $error_message ?></div>
    <?php endif; ?>

    <form method="post" class="mb-3">
        <div class="mb-3">
            <label class="form-label">ID Bahan</label>
            <input type="text" name="id_bahan" class="form-control" value="<?= $new_id_bahan ?>" readonly>
        </div>
        <div class="mb-3">
            <label class="form-label">Nama Bahan</label>
            <input type="text" name="nama_bahan" class="form-control" autocomplete="off" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Stok</label>
            <input type="number" name="stok" class="form-control" required>
        </div>
        <div class="mb-3">
            <label for="satuan" class="form-label">Satuan</label>
            <select class="form-select" name="satuan" required>
                <option value="">-- Pilih Satuan --</option>
                <option value="gram">Gram</option>
                <option value="kg">Kilogram</option>
                <option value="ml">Mililiter</option>
                <option value="liter">Liter</option>
                <option value="pcs">Pcs</option>
                <option value="bungkus">Bungkus</option>
                <option value="botol">Botol</option>
                <option value="kaleng">Kaleng</option>
                <option value="pak">Pak</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Harga</label>
            <input type="number" name="harga" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Tanggal Masuk</label>
            <input type="date" name="tanggal_masuk" class="form-control" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Tanggal Expired (Opsional)</label>
            <input type="date" name="tanggal_expired" class="form-control">
        </div>
        <button type="submit" name="submit" class="btn btn-primary">Tambah</button>
        <a href="bahan.php" class="btn btn-secondary">Kembali</a>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
