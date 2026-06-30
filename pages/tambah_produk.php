<?php
include '../includes/config.php';
include '../includes/header.php';

if (isset($_POST['submit'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama_produk']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $harga_hot = !empty($_POST['harga_hot']) ? (int) $_POST['harga_hot'] : null;
    $harga_ice = !empty($_POST['harga_ice']) ? (int) $_POST['harga_ice'] : null;

    // Auto-generate ID Produk
    $query_id = mysqli_query($conn, "SELECT id_produk FROM produk ORDER BY id_produk DESC LIMIT 1");
    $last_id = mysqli_fetch_assoc($query_id);
    if ($last_id) {
        $num = (int) substr($last_id['id_produk'], 2) + 1;
        $new_id = 'PD' . str_pad($num, 3, '0', STR_PAD_LEFT);
    } else {
        $new_id = 'PD001';
    }

    $query = "INSERT INTO produk (id_produk, nama_produk, kategori, harga_hot, harga_ice)
              VALUES ('$new_id', '$nama', '$kategori', " . ($harga_hot !== null ? $harga_hot : "NULL") . ", " . ($harga_ice !== null ? $harga_ice : "NULL") . ")";

    if (mysqli_query($conn, $query)) {
        echo "
        <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: 'Produk berhasil ditambahkan!',
                timer: 2000,
                showConfirmButton: false
            }).then(() => {
                window.location='produk.php';
            });
        </script>";
    } else {
        echo "
        <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Oops!',
                text: 'Gagal menambahkan produk!',
            });
        </script>";
    }
}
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

    h2 {
        font-family: 'eFootball-Stencil';
        color: #fff;
    }

    label {
        font-family: 'eFootball-Bold';
        color: rgb(224, 224, 26);
        margin-bottom: 0.3rem;
    }

    input.form-control,
    select.form-select {
        background-color: rgb(13, 13, 97);
        color: rgb(224, 224, 26);
        font-family: 'eFootball-Regular';
        border: 3px solid rgb(224, 224, 26);
        padding: 0.5rem 1rem;
        border-radius: 0.5rem;
        transition: all 0.3s ease;
    }

    input.form-control::placeholder {
        color: rgba(224, 224, 26, 0.7);
    }

    input.form-control:focus,
    select.form-select:focus {
        background-color: rgb(3, 3, 120);
        border-color: rgb(255, 255, 100);
        color: #fff;
        outline: none;
        box-shadow: 0 0 10px rgba(224, 224, 26, 0.5);
    }

    .btn-primary {
        background-color: rgb(224, 224, 26);
        color: rgb(13, 13, 97);
        border: none;
        font-family: 'eFootball-Bold';
    }

    .btn-primary:hover {
        background-color: rgb(255, 255, 100);
        color: rgb(13, 13, 97);
    }

    .btn-secondary {
        background-color: rgb(13, 13, 97);
        color: rgb(224, 224, 26);
        border: 2px solid rgb(224, 224, 26);
        font-family: 'eFootball-Regular';
    }

    .btn-secondary:hover {
        background-color: rgb(2, 2, 100);
        color: #fff;
    }
</style>

<div class="container mt-4">
    <h2>Tambah Produk Baru</h2>
    <form method="post">
        <div class="mb-3">
            <label for="nama_produk" class="form-label">Nama Produk</label>
            <input type="text" name="nama_produk" id="nama_produk" class="form-control" required>
        </div>
        <div class="mb-3">
            <label for="kategori" class="form-label">Kategori</label>
            <select name="kategori" id="kategori" class="form-select" required>
                <option value="">-- Pilih Kategori --</option>
                <option value="Tea">Tea</option>
                <option value="Coffee">Coffee</option>
                <option value="Non Coffee">Non Coffee</option>
                <option value="Other Drink">Other Drink</option>
                <option value="Other Drink">Main Course</option>
                <option value="Other Drink">Snack</option>
            </select>
        </div>
        <div class="mb-3">
            <label for="harga_hot" class="form-label">Harga Hot (opsional)</label>
            <input type="number" name="harga_hot" id="harga_hot" class="form-control" placeholder="Contoh: 15000">
        </div>
        <div class="mb-3">
            <label for="harga_ice" class="form-label">Harga Ice (opsional)</label>
            <input type="number" name="harga_ice" id="harga_ice" class="form-control" placeholder="Contoh: 17000">
        </div>
        <button type="submit" name="submit" class="btn btn-primary me-2">Tambah</button>
        <a href="produk.php" class="btn btn-secondary">Kembali</a>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
