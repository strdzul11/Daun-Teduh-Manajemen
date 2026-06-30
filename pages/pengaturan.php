<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/user_functions.php';
require_once '../includes/access_control.php';

// Cek login dan akses khusus Admin
requireLogin();
checkAccess('pengaturan');

// Ambil data pengaturan
$settings_query = mysqli_query($conn, "SELECT * FROM pengaturan");
$settings = [];
while ($row = mysqli_fetch_assoc($settings_query)) {
    $settings[$row['kunci']] = $row['nilai'];
}

// Proses submit form
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    $nama_kafe = mysqli_real_escape_string($conn, $_POST['nama_kafe']);
    $alamat_kafe = mysqli_real_escape_string($conn, $_POST['alamat_kafe']);
    $telp_kafe = mysqli_real_escape_string($conn, $_POST['telp_kafe']);
    $pesan_footer = mysqli_real_escape_string($conn, $_POST['pesan_footer']);

    $queries = [
        "INSERT INTO pengaturan (kunci, nilai) VALUES ('nama_kafe', '$nama_kafe') ON DUPLICATE KEY UPDATE nilai = '$nama_kafe'",
        "INSERT INTO pengaturan (kunci, nilai) VALUES ('alamat_kafe', '$alamat_kafe') ON DUPLICATE KEY UPDATE nilai = '$alamat_kafe'",
        "INSERT INTO pengaturan (kunci, nilai) VALUES ('telp_kafe', '$telp_kafe') ON DUPLICATE KEY UPDATE nilai = '$telp_kafe'",
        "INSERT INTO pengaturan (kunci, nilai) VALUES ('pesan_footer', '$pesan_footer') ON DUPLICATE KEY UPDATE nilai = '$pesan_footer'"
    ];

    $success = true;
    foreach ($queries as $q) {
        if (!mysqli_query($conn, $q)) {
            $success = false;
            break;
        }
    }

    if ($success) {
        $success_message = "Pengaturan berhasil diperbarui!";
        // Refresh data settings
        $settings['nama_kafe'] = $_POST['nama_kafe'];
        $settings['alamat_kafe'] = $_POST['alamat_kafe'];
        $settings['telp_kafe'] = $_POST['telp_kafe'];
        $settings['pesan_footer'] = $_POST['pesan_footer'];
    } else {
        $error_message = "Gagal memperbarui pengaturan: " . mysqli_error($conn);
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

    h2 {
        font-family: eFootball-Stencil;
        color: #fff;
    }

    .settings-card {
        background: rgba(13, 13, 97, 0.8) !important;
        border: 3px solid rgb(224, 224, 26) !important;
        border-radius: 1.5rem !important;
        color: #fff;
        backdrop-filter: blur(8px);
        box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.37);
        max-width: 700px;
        margin: 2rem auto;
    }

    .settings-title {
        font-family: eFootball-Bold;
        color: rgb(224, 224, 26);
        border-bottom: 2px solid rgb(224, 224, 26);
        padding-bottom: 0.8rem;
        margin-bottom: 1.5rem;
        text-align: center;
    }

    .form-label {
        font-family: eFootball-Bold;
        color: rgb(224, 224, 26) !important;
    }

    .form-control, .form-select {
        background-color: rgba(13, 13, 97, 0.6) !important;
        border: 2px solid rgb(224, 224, 26) !important;
        color: #fff !important;
        border-radius: 0.5rem !important;
        font-family: eFootball-Regular;
        padding: 0.6rem 1rem;
    }

    .form-control:focus, .form-select:focus {
        background-color: rgb(13, 13, 97) !important;
        border-color: #fff !important;
        box-shadow: 0 0 10px rgba(224, 224, 26, 0.5) !important;
    }

    .btn-warning {
        background-color: rgb(224, 224, 26) !important;
        color: rgb(13, 13, 97) !important;
        font-family: eFootball-Bold;
        border: none !important;
        padding: 0.8rem 2rem;
        border-radius: 0.5rem;
        font-size: 1.1rem;
        transition: all 0.3s ease;
    }

    .btn-warning:hover {
        background-color: #fff !important;
        color: rgb(13, 13, 97) !important;
        box-shadow: 0 0 15px rgba(224, 224, 26, 0.8);
    }
</style>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Pengaturan Kafe</h2>
    </div>

    <?php if ($success_message): ?>
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: '<?= $success_message ?>',
                confirmButtonColor: 'rgb(13, 13, 97)',
                confirmButtonText: 'OK'
            });
        </script>
    <?php endif; ?>

    <?php if ($error_message): ?>
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Gagal!',
                text: '<?= $error_message ?>',
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'OK'
            });
        </script>
    <?php endif; ?>

    <div class="card settings-card p-4">
        <h3 class="settings-title"><i class="bi bi-gear-fill me-2"></i>Konfigurasi Profil & Struk Kafe</h3>
        <form method="post" action="">
            <div class="mb-4">
                <label for="nama_kafe" class="form-label">Nama Kafe</label>
                <input type="text" name="nama_kafe" id="nama_kafe" class="form-control" value="<?= htmlspecialchars($settings['nama_kafe'] ?? '') ?>" required>
            </div>
            
            <div class="mb-4">
                <label for="alamat_kafe" class="form-label">Alamat Kafe</label>
                <textarea name="alamat_kafe" id="alamat_kafe" class="form-control" rows="3" required><?= htmlspecialchars($settings['alamat_kafe'] ?? '') ?></textarea>
            </div>

            <div class="mb-4">
                <label for="telp_kafe" class="form-label">No. Telepon Kafe</label>
                <input type="text" name="telp_kafe" id="telp_kafe" class="form-control" value="<?= htmlspecialchars($settings['telp_kafe'] ?? '') ?>" required>
            </div>

            <div class="mb-4">
                <label for="pesan_footer" class="form-label">Pesan Footer Struk</label>
                <input type="text" name="pesan_footer" id="pesan_footer" class="form-control" value="<?= htmlspecialchars($settings['pesan_footer'] ?? '') ?>" required>
            </div>

            <div class="text-center mt-5">
                <button type="submit" name="submit" class="btn btn-warning w-100">
                    <i class="bi bi-check-circle-fill me-2"></i>Simpan Pengaturan
                </button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
