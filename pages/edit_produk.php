<?php
include '../includes/config.php';
include '../includes/header.php';

if (!isset($_GET['id'])) {
    echo "<script>alert('ID tidak ditemukan.'); window.location.href = 'produk.php';</script>";
    exit;
}

$id = mysqli_real_escape_string($conn, $_GET['id']);

$query = "SELECT * FROM produk WHERE id_produk = '$id'";
$result = mysqli_query($conn, $query);
$produk = mysqli_fetch_assoc($result);

if (!$produk) {
    echo "<script>alert('Produk tidak ditemukan.'); window.location.href = 'produk.php';</script>";
    exit;
}

$kategoriQuery = mysqli_query($conn, "SELECT DISTINCT kategori FROM produk");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_produk = mysqli_real_escape_string($conn, $_POST['nama_produk']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $harga_hot = mysqli_real_escape_string($conn, $_POST['harga_hot']);
    $harga_ice = mysqli_real_escape_string($conn, $_POST['harga_ice']);

    $update = mysqli_query($conn, "UPDATE produk SET 
        nama_produk = '$nama_produk', 
        kategori = '$kategori',
        harga_hot = '$harga_hot',
        harga_ice = '$harga_ice'
        WHERE id_produk = '$id'
    ");

    if ($update) {
        echo "
        <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: 'Data produk berhasil diperbarui.',
                confirmButtonColor: '#3085d6',
                confirmButtonText: 'OK'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'produk.php';
                }
            });
        </script>
        ";
    } else {
        echo "
        <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Oops...',
                text: 'Gagal memperbarui data.',
                confirmButtonColor: '#d33'
            });
        </script>
        ";
    }
}
?>

<!-- SweetAlert CDN -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
    <h2>Edit Produk</h2>
    <form method="post">
        <div class="mb-3">
            <label for="nama_produk" class="form-label">Nama Produk</label>
            <input type="text" class="form-control" name="nama_produk" value="<?= htmlspecialchars($produk['nama_produk']) ?>" required>
        </div>
        <div class="mb-3">
            <label for="kategori" class="form-label">Kategori</label>
            <select class="form-select" name="kategori" required>
                <option value="">-- Pilih Kategori --</option>
                <?php while ($kat = mysqli_fetch_assoc($kategoriQuery)) : ?>
                    <option value="<?= $kat['kategori']; ?>" <?= $produk['kategori'] == $kat['kategori'] ? 'selected' : '' ?>>
                        <?= $kat['kategori']; ?>
                    </option>
                <?php endwhile; ?>
            </select>

        </div>
        <div class="mb-3">
            <label for="harga_hot" class="form-label">Harga Hot</label>
            <input type="number" class="form-control" name="harga_hot" value="<?= htmlspecialchars($produk['harga_hot']) ?>">
        </div>
        <div class="mb-3">
            <label for="harga_ice" class="form-label">Harga Ice</label>
            <input type="number" class="form-control" name="harga_ice" value="<?= htmlspecialchars($produk['harga_ice']) ?>">
        </div>
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        <a href="produk.php" class="btn btn-secondary">Batal</a>
    </form>
</div>

<?php include '../includes/footer.php'; ?>