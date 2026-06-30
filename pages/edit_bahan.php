<?php
include '../includes/config.php';

$id_bahan = $_GET['id']; 
$query = mysqli_query($conn, "SELECT * FROM bahan WHERE id_bahan = '$id_bahan'");
$data = mysqli_fetch_assoc($query);

if (!$data) {
    die("Data bahan tidak ditemukan.");
}

if (isset($_POST['submit'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama_bahan']);
    $stok = (int) $_POST['stok'];
    $satuan = mysqli_real_escape_string($conn, $_POST['satuan']);
    $harga = (int) $_POST['harga'];
    $tanggal_masuk = mysqli_real_escape_string($conn, $_POST['tanggal_masuk']);
    $tanggal_expired = !empty($_POST['tanggal_expired']) ? mysqli_real_escape_string($conn, $_POST['tanggal_expired']) : null;

    $update = mysqli_query($conn, "UPDATE bahan SET 
        nama_bahan = '$nama',
        stok = $stok,
        satuan = '$satuan',
        harga = $harga,
        tanggal_masuk = '$tanggal_masuk',
        tanggal_expired = " . ($tanggal_expired ? "'$tanggal_expired'" : "NULL") . "
        WHERE id_bahan = '$id_bahan'
    ");

    if ($update) {
        header("Location: bahan.php?success=edit");
        exit;
    } else {
        $error_message = "Gagal mengupdate data. Error: " . mysqli_error($conn);
    }
}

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
        border: 2px solid rgb(224, 224, 26);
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
    <h2>Edit Bahan</h2>

    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger"><?= $error_message ?></div>
    <?php endif; ?>

    <form method="post">
        <div class="mb-3">
            <label class="form-label">ID Bahan</label>
            <input type="text" class="form-control" value="<?= $data['id_bahan'] ?>" readonly>
        </div>
        <div class="mb-3">
            <label class="form-label">Nama Bahan</label>
            <input type="text" name="nama_bahan" class="form-control" value="<?= $data['nama_bahan'] ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Stok</label>
            <input type="number" name="stok" class="form-control" value="<?= $data['stok'] ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Satuan</label>
            <select name="satuan" class="form-select" required>
                <?php
                $satuan_list = ['gram', 'kg', 'ml', 'liter', 'pcs', 'bungkus', 'botol', 'kaleng', 'pak'];
                foreach ($satuan_list as $s) {
                    $selected = ($data['satuan'] == $s) ? 'selected' : '';
                    echo "<option value='$s' $selected>$s</option>";
                }
                ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Harga</label>
            <input type="number" name="harga" class="form-control" value="<?= $data['harga'] ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Tanggal Masuk</label>
            <input type="date" name="tanggal_masuk" class="form-control" value="<?= $data['tanggal_masuk'] ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Tanggal Expired (Opsional)</label>
            <input type="date" name="tanggal_expired" class="form-control" value="<?= $data['tanggal_expired'] ?>">
        </div>
        <button type="submit" name="submit" class="btn btn-primary">Simpan Perubahan</button>
        <a href="bahan.php" class="btn btn-secondary">Kembali</a>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
