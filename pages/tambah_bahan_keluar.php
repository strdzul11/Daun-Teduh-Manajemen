<?php
include '../includes/config.php';
include '../includes/header.php';

// Ambil data bahan
$bahanQuery = mysqli_query($conn, "SELECT * FROM bahan ORDER BY nama_bahan ASC");

// Proses form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_bahan = mysqli_real_escape_string($conn, $_POST['id_bahan']);
    $jumlah = mysqli_real_escape_string($conn, $_POST['jumlah']);
    $tanggal_input = mysqli_real_escape_string($conn, $_POST['tanggal']);

    // Ambil waktu server
    date_default_timezone_set('Asia/Jakarta');
    $waktu_sekarang = date('H:i:s');
    $tanggal = $tanggal_input . ' ' . $waktu_sekarang;

    // Cek stok
    $cekStok = mysqli_query($conn, "SELECT stok FROM bahan WHERE id_bahan = '$id_bahan'");
    $dataStok = mysqli_fetch_assoc($cekStok);
    $stok_sekarang = $dataStok['stok'];

    if ($jumlah > $stok_sekarang) {
        echo "<script>
            Swal.fire({
                icon: 'warning',
                title: 'Stok Tidak Cukup',
                text: 'Jumlah melebihi stok tersedia.',
                confirmButtonText: 'OK'
            });
        </script>";
    } else {
        // Simpan ke tabel bahan_keluar
        $user_id = $_SESSION['user_id']; // Ambil ID user yang sedang login
        $insert = mysqli_query($conn, "INSERT INTO bahan_keluar (id_bahan, jumlah, tanggal_keluar, user_id) VALUES ('$id_bahan', '$jumlah', '$tanggal', '$user_id')");

        if ($insert) {
            // Update stok bahan
            mysqli_query($conn, "UPDATE bahan SET stok = stok - $jumlah WHERE id_bahan = '$id_bahan'");

            echo "<script>
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: 'Data bahan keluar berhasil ditambahkan.',
                    confirmButtonText: 'OK'
                }).then(() => {
                    window.location.href = 'bahan.php';
                });
            </script>";
        } else {
            echo "<script>
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal!',
                    text: 'Data gagal ditambahkan.',
                    confirmButtonText: 'OK'
                });
            </script>";
        }
    }
}
?>

<div class="container mt-4">
    <h2>Tambah Bahan Keluar</h2>
    <form method="post">
        <div class="mb-3">
            <label for="id_bahan" class="form-label">Pilih Bahan</label>
            <select name="id_bahan" class="form-select" required>
                <option value="">-- Pilih Bahan --</option>
                <?php while ($row = mysqli_fetch_assoc($bahanQuery)) : ?>
                    <option value="<?= $row['id_bahan'] ?>"><?= $row['nama_bahan'] ?> (Stok: <?= $row['stok'] ?>)</option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="mb-3">
            <label for="jumlah" class="form-label">Jumlah Keluar</label>
            <input type="number" name="jumlah" class="form-control" min="1" required>
        </div>
        <div class="mb-3">
            <label for="tanggal" class="form-label">Tanggal Keluar</label>
            <input type="date" name="tanggal" class="form-control" required>
            <small class="text-white">Waktu akan diambil otomatis dari sistem saat data disimpan.</small>
        </div>
        <button type="submit" class="btn btn-primary">Simpan</button>
        <a href="bahan.php" class="btn btn-secondary">Batal</a>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php include '../includes/footer.php'; ?>
