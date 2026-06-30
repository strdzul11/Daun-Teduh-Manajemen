<?php
include '../includes/config.php';
include '../includes/header.php';

// Proses tambah bahan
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
        echo "
        <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: 'Bahan berhasil ditambahkan!',
                showConfirmButton: true,
                confirmButtonText: 'Oke',
                customClass: {
                    popup: 'swal2-popup',
                    confirmButton: 'swal2-confirm'
                }
            }).then(() => {
                window.location='bahan.php';
            });
        </script>";
    } else {
        echo "
        <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Oops!',
                text: 'Gagal menambahkan bahan!',
                showConfirmButton: true,
                confirmButtonText: 'Oke',
                customClass: {
                    popup: 'swal2-popup',
                    confirmButton: 'swal2-confirm'
                }
            });
        </script>";
    }
}

// Proses edit bahan
if (isset($_POST['edit'])) {
    $id_bahan = mysqli_real_escape_string($conn, $_POST['id_bahan']);
    $nama = mysqli_real_escape_string($conn, $_POST['nama_bahan']);
    $stok = (int) $_POST['stok'];
    $satuan = mysqli_real_escape_string($conn, $_POST['satuan']);
    $harga = (int) $_POST['harga'];
    $tanggal_masuk = mysqli_real_escape_string($conn, $_POST['tanggal_masuk']);
    $tanggal_expired = !empty($_POST['tanggal_expired']) ? mysqli_real_escape_string($conn, $_POST['tanggal_expired']) : null;

    $query = "UPDATE bahan SET 
              nama_bahan = '$nama',
              stok = $stok,
              satuan = '$satuan',
              harga = $harga,
              tanggal_masuk = '$tanggal_masuk',
              tanggal_expired = " . ($tanggal_expired ? "'$tanggal_expired'" : "NULL") . "
              WHERE id_bahan = '$id_bahan'";

    if (mysqli_query($conn, $query)) {
        echo "
        <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: 'Bahan berhasil diperbarui!',
                showConfirmButton: true,
                confirmButtonText: 'Oke',
                customClass: {
                    popup: 'swal2-popup',
                    confirmButton: 'swal2-confirm'
                }
            }).then(() => {
                window.location='bahan.php';
            });
        </script>";
    } else {
        echo "
        <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Oops!',
                text: 'Gagal memperbarui bahan!',
                showConfirmButton: true,
                confirmButtonText: 'Oke',
                customClass: {
                    popup: 'swal2-popup',
                    confirmButton: 'swal2-confirm'
                }
            });
        </script>";
    }
}

// Proses hapus bahan
if (isset($_GET['action']) && $_GET['action'] == 'hapus' && isset($_GET['id'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);

    $query = "DELETE FROM bahan WHERE id_bahan = '$id'";

    if (mysqli_query($conn, $query)) {
        echo "
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: 'Bahan berhasil dihapus!',
                showConfirmButton: true,
                confirmButtonText: 'Oke',
                customClass: {
                    popup: 'swal2-popup',
                    confirmButton: 'swal2-confirm'
                }
            }).then(() => {
                window.location='bahan.php';
            });
        </script>";
    } else {
        echo "
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Oops!',
                text: 'Gagal menghapus bahan!',
                showConfirmButton: true,
                confirmButtonText: 'Oke',
                customClass: {
                    popup: 'swal2-popup',
                    confirmButton: 'swal2-confirm'
                }
            });
        </script>";
    }
}

$query = "SELECT * FROM bahan ORDER BY id_bahan ASC";
$result = mysqli_query($conn, $query);

// Pagination settings
$entries_per_page = isset($_GET['entries']) ? (int)$_GET['entries'] : 10;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$total_records = mysqli_num_rows($result);
$total_pages = ceil($total_records / $entries_per_page);
$offset = ($current_page - 1) * $entries_per_page;

// Get paginated data
$query .= " LIMIT $offset, $entries_per_page";
$result = mysqli_query($conn, $query);

// Generate ID Bahan otomatis untuk modal tambah bahan
$query_id = mysqli_query($conn, "SELECT id_bahan FROM bahan ORDER BY id_bahan DESC LIMIT 1");
$data_id = mysqli_fetch_assoc($query_id);
if ($data_id) {
    $last_id_num = (int) substr($data_id['id_bahan'], 3);
    $next_id_num = $last_id_num + 1;
    $new_id_bahan_php = 'BHN' . str_pad($next_id_num, 3, '0', STR_PAD_LEFT);
} else {
    $new_id_bahan_php = 'BHN001';
}
?>

<!-- Tambahkan DataTables CSS -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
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
        scrollbar-width: none;
        -ms-overflow-style: none;
    }

    .card {
        background: rgba(13, 13, 97, 0.9);
        border: 3px solid rgb(224, 224, 26);
        border-radius: 12px;
    }

    .table {
        margin-bottom: 0;
    }

    .table th {
        font-weight: bold;
        background-color: rgb(224, 224, 26);
        color: rgb(13, 13, 97);
        border-bottom: 2px solid rgb(224, 224, 26);
    }

    .table td {
        vertical-align: middle;
        background-color: rgb(13, 13, 97) !important;
        color: rgb(224, 224, 26) !important;
        border-bottom: 2px solid rgb(224, 224, 26);
    }

    .table tr:hover td {
        background-color: rgb(0, 7, 102) !important;
        color: #fff !important;
    }

    .btn-group {
        gap: 5px;
    }

    .btn {
        border: none;
        border-radius: 8px;
        font-weight: bold;
        transition: all 0.3s ease;
    }

    .btn:hover {
        transform: translateY(-2px);
    }

    .btn-warning {
        background-color: rgb(224, 224, 26);
        color: rgb(13, 13, 97);
    }

    .btn-danger {
        background-color: #dc3545;
        color: #fff;
    }

    h2 {
        font-family: "eFootball-Stencil", sans-serif;
        color: #fff;
    }

    .sortable {
        cursor: pointer;
        position: relative;
        user-select: none;
    }

    .sortable i {
        margin-left: 5px;
        font-size: 1em;
        opacity: 1;
        color: rgb(13, 13, 97);
        font-weight: bold;
    }

    .sortable.asc i::before {
        content: "\F143";
        font-family: "Bootstrap Icons";
    }

    .sortable.desc i::before {
        content: "\F13D";
        font-family: "Bootstrap Icons";
    }

    .pagination {
        margin: 0;
    }

    .page-link {
        background-color: rgb(13, 13, 97);
        color: rgb(224, 224, 26);
        border: 2px solid rgb(224, 224, 26);
        margin: 0 2px;
        border-radius: 5px;
        font-weight: bold;
    }

    .page-link:hover {
        background-color: rgb(224, 224, 26);
        color: rgb(13, 13, 97);
        border-color: rgb(224, 224, 26);
    }

    .page-item.active .page-link {
        background-color: rgb(224, 224, 26);
        border-color: rgb(224, 224, 26);
        color: rgb(13, 13, 97);
    }

    .page-item.disabled .page-link {
        background-color: rgb(13, 13, 97);
        border-color: rgba(224, 224, 26, 0.3);
        color: rgba(224, 224, 26, 0.3);
    }

    .form-select {
        background-color: rgb(13, 13, 97);
        color: rgb(224, 224, 26);
        border: 3px solid rgb(224, 224, 26);
        border-radius: 8px;
        font-weight: bold;
        padding: 0.5rem 2rem 0.5rem 1rem;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23f9f90a' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right 0.75rem center;
        background-size: 16px 12px;
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
    }

    .form-select:focus {
        background-color: rgb(13, 13, 97);
        color: rgb(224, 224, 26);
        border-color: rgb(224, 224, 26);
        box-shadow: 0 0 0 0.25rem rgba(224, 224, 26, 0.25);
    }

    .form-select option {
        background-color: rgb(13, 13, 97);
        color: rgb(224, 224, 26);
        padding: 0.5rem;
    }

    label {
        color: rgb(224, 224, 26);
    }

    .text-info {
        color: rgb(224, 224, 26) !important;
        font-weight: bold;
    }

    .table-container {
        border-radius: 15px;
        padding: 1rem;
        margin: 0 1rem;
    }

    .table {
        width: 100%;
        margin-bottom: 0.5rem;
        background-color: transparent;
        border-collapse: separate;
        border-spacing: 0;
    }

    .card-body {
        padding: 1rem;
    }

    .mb-4 {
        margin-bottom: 1rem !important;
    }

    .mb-3 {
        margin-bottom: 0.75rem !important;
    }

    .mt-3 {
        margin-top: 0.75rem !important;
    }

    .mt-4 {
        margin-top: 1rem !important;
    }

    /* Modal Styling */
    .modal-content {
        background: rgba(13, 13, 97, 0.95);
        border: 3px solid rgb(224, 224, 26);
        border-radius: 12px;
    }

    .modal-header {
        border-bottom: 2px solid rgb(224, 224, 26);
        padding: 1rem;
    }

    .modal-title {
        color: rgb(224, 224, 26);
        font-family: "eFootball-Stencil", sans-serif;
    }

    .modal-body {
        padding: 1.5rem;
    }

    .modal-footer {
        border-top: 2px solid rgb(224, 224, 26);
        padding: 1rem;
    }

    .modal-backdrop.show {
        opacity: 0.8;
        backdrop-filter: blur(5px);
    }

    .form-control {
        background-color: rgba(13, 13, 97, 0.8);
        border: 2px solid rgb(224, 224, 26);
        color: rgb(224, 224, 26);
        border-radius: 8px;
    }

    .form-control:focus {
        background-color: rgba(13, 13, 97, 0.9);
        border-color: rgb(224, 224, 26);
        color: rgb(224, 224, 26);
        box-shadow: 0 0 0 0.25rem rgba(224, 224, 26, 0.25);
    }

    .form-control::placeholder {
        color: rgba(224, 224, 26, 0.5);
    }

    .btn-close {
        filter: invert(1) grayscale(100%) brightness(200%);
    }

    .btn-secondary {
        background-color: rgba(108, 117, 125, 0.8);
        border: 2px solid rgb(224, 224, 26);
        color: rgb(224, 224, 26);
    }

    .btn-secondary:hover {
        background-color: rgba(108, 117, 125, 0.9);
        border-color: rgb(224, 224, 26);
        color: rgb(224, 224, 26);
    }

    /* Date picker icon styling */
    input[type="date"]::-webkit-calendar-picker-indicator {
        filter: invert(1) sepia(100%) saturate(10000%) hue-rotate(0deg);
        cursor: pointer;
    }

    input[type="date"]::-webkit-datetime-edit {
        color: rgb(224, 224, 26);
    }

    input[type="date"]::-webkit-datetime-edit-fields-wrapper {
        color: rgb(224, 224, 26);
    }

    .text-warning {
        color: rgb(224, 224, 26) !important;
    }

    /* SweetAlert2 Custom Styling */
    .swal2-popup {
        background: white !important;
        border: none !important;
        border-radius: 12px !important;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        color: black !important; /* Ensure all text inside is black by default */
    }

    .swal2-title {
        color: black !important;
        font-family: "eFootball-Stencil", sans-serif;
    }

    .swal2-html-container {
        color: black !important;
    }

    .swal2-confirm,
    .swal2-cancel {
        border-radius: 8px !important;
        font-weight: bold !important;
        transition: all 0.3s ease !important;
    }

    .swal2-confirm {
        background-color: #ADD8E6 !important; /* Light blue button */
        color: black !important; /* Black text on button */
    }

    .swal2-cancel {
        background-color: #6c757d !important;
        color: white !important;
    }

    .swal2-success .swal2-success-line-tip,
    .swal2-success .swal2-success-line-long {
        background-color: #4CAF50 !important;
    }
    .swal2-success .swal2-success-ring {
        border-color: #4CAF50 !important;
    }
    .swal2-success-circular-line-right {
        background-color: white !important;
    }

    /* Backdrop blur */
    .swal2-backdrop-show {
        backdrop-filter: blur(5px);
    }

    /* Custom input styling for SweetAlert2 forms */
    .swal2-html-container .form-control,
    .swal2-html-container .form-select {
        background-color: #f0f0f0 !important; /* Lighter background for form inputs */
        border: 1px solid #ccc !important;
        color: black !important;
    }
    .swal2-html-container .form-control::placeholder {
        color: #888 !important;
    }
    .swal2-html-container .input-group-text {
        background-color: #e0e0e0 !important;
        border: 1px solid #ccc !important;
        color: black !important;
    }
    .swal2-html-container label {
        color: black !important; /* Label text to black */
    }
    .swal2-html-container .card {
        background-color: #f8f8f8 !important; /* Card background in form */
        border-color: #ddd !important;
    }
    .swal2-html-container .card-header {
        background-color: #eee !important;
        border-color: #ddd !important;
    }
    .swal2-html-container .text-warning {
        color: #333 !important; /* Make card header title darker for contrast */
    }
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="table-container">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Kelola Bahan</h2>
                    <div class="d-flex flex-wrap gap-2">
                        <?php if (isAdmin()): ?>
                            <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#tambahBahanModal">
                                <i class="bi bi-plus-circle-fill"></i> Tambah Bahan
                            </button>
                        <?php endif; ?>
                        <a href="bahan_masuk.php" class="btn btn-sm bm" style="background-color: rgb(224, 224, 26); color: rgb(13, 13, 97); font-family: eFootball-Bold; padding: .5rem 1rem; border-radius: .5rem;">
                            <i class="bi bi-arrow-down-circle-fill"></i> Bahan Masuk
                        </a>
                        <a href="bahan_keluar.php" class="btn btn-sm" style="background-color: rgb(13, 13, 97); color: rgb(224, 224, 26); font-family: eFootball-Bold; padding: .5rem 1rem; border-radius: .5rem; border: 3px solid rgb(224, 224, 26);">
                            <i class="bi bi-arrow-up-circle-fill"></i> Bahan Keluar
                        </a>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="d-flex align-items-center">
                                <label class="me-2">Show</label>
                                <select class="form-select form-select-sm" id="entriesPerPage" style="width: 70px;">
                                    <option value="5" <?php echo $entries_per_page == 5 ? 'selected' : ''; ?>>5</option>
                                    <option value="10" <?php echo $entries_per_page == 10 ? 'selected' : ''; ?>>10</option>
                                    <option value="25" <?php echo $entries_per_page == 25 ? 'selected' : ''; ?>>25</option>
                                    <option value="50" <?php echo $entries_per_page == 50 ? 'selected' : ''; ?>>50</option>
                                </select>
                                <label class="ms-2">entries</label>
                            </div>
                            <div class="text-info">
                                Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $entries_per_page, $total_records); ?> of <?php echo $total_records; ?> entries
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover" id="tabelBahan">
                                <thead class="table-dark text-center">
                                    <tr>
                                        <th class="sortable" data-sort="id_bahan">ID Bahan <i class="bi bi-arrow-down-up"></i></th>
                                        <th class="sortable" data-sort="nama_bahan">Nama Bahan <i class="bi bi-arrow-down-up"></i></th>
                                        <th class="sortable" data-sort="stok">Stok <i class="bi bi-arrow-down-up"></i></th>
                                        <th class="sortable" data-sort="harga">Harga Satuan <i class="bi bi-arrow-down-up"></i></th>
                                        <th class="sortable" data-sort="total">Harga Total <i class="bi bi-arrow-down-up"></i></th>
                                        <th class="sortable" data-sort="tanggal_masuk">Tanggal Masuk <i class="bi bi-arrow-down-up"></i></th>
                                        <th class="sortable" data-sort="tanggal_expired">Tanggal Kadaluarsa <i class="bi bi-arrow-down-up"></i></th>
                                        <?php if (isAdmin()): ?>
                                            <th>Aksi</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody class="text-center">
                                    <?php while ($row = mysqli_fetch_assoc($result)) : ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['id_bahan']) ?></td>
                                            <td><?= htmlspecialchars($row['nama_bahan']) ?></td>
                                            <td data-value="<?= $row['stok'] ?>"><?= htmlspecialchars($row['stok']) . ' ' . htmlspecialchars($row['satuan']) ?></td>
                                            <td data-value="<?= $row['harga'] ?>"><?= 'Rp' . number_format($row['harga'], 0, ',', '.') ?></td>
                                            <td data-value="<?= $row['stok'] * $row['harga'] ?>"><?= 'Rp' . number_format($row['stok'] * $row['harga'], 0, ',', '.') ?></td>
                                            <td data-value="<?= strtotime($row['tanggal_masuk']) ?>"><?= htmlspecialchars(date('d/m/Y', strtotime($row['tanggal_masuk']))) ?></td>
                                            <td data-value="<?= !empty($row['tanggal_expired']) ? strtotime($row['tanggal_expired']) : '' ?>"><?= !empty($row['tanggal_expired']) ? htmlspecialchars(date('d/m/Y', strtotime($row['tanggal_expired']))) : '-' ?></td>
                                            <?php if (isAdmin()): ?>
                                                <td>
                                                    <div class="btn-group">
                                                        <button type="button" class="btn btn-sm btn-warning"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#editBahanModal<?= $row['id_bahan'] ?>">
                                                            <i class="fas fa-pen-to-square"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-danger"
                                                            onclick="konfirmasiHapus('<?= $row['id_bahan'] ?>')">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            <?php endif; ?>
                                        </tr>

                                        <!-- Modal Edit Bahan -->
                                        <div class="modal fade" id="editBahanModal<?= $row['id_bahan'] ?>" tabindex="-1">
                                            <div class="modal-dialog modal-lg">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Edit Bahan</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form method="post" action="">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="id_bahan" value="<?= $row['id_bahan'] ?>">
                                                            <div class="row">
                                                                <!-- Kolom Kiri - Informasi Dasar -->
                                                                <div class="col-md-6">
                                                                    <div class="card bg-transparent border-warning mb-3">
                                                                        <div class="card-header bg-transparent border-warning">
                                                                            <h6 class="mb-0 text-warning">Informasi Dasar</h6>
                                                                        </div>
                                                                        <div class="card-body">
                                                                            <div class="mb-3">
                                                                                <label class="form-label">Nama Bahan</label>
                                                                                <input type="text" name="nama_bahan" class="form-control" 
                                                                                       value="<?= htmlspecialchars($row['nama_bahan']) ?>" required>
                                                                            </div>
                                                                            <div class="mb-3">
                                                                                <label class="form-label">Satuan</label>
                                                                                <select class="form-select" name="satuan" required>
                                                                                    <option value="">-- Pilih Satuan --</option>
                                                                                    <option value="gram" <?= $row['satuan'] == 'gram' ? 'selected' : '' ?>>Gram</option>
                                                                                    <option value="kg" <?= $row['satuan'] == 'kg' ? 'selected' : '' ?>>Kilogram</option>
                                                                                    <option value="ml" <?= $row['satuan'] == 'ml' ? 'selected' : '' ?>>Mililiter</option>
                                                                                    <option value="liter" <?= $row['satuan'] == 'liter' ? 'selected' : '' ?>>Liter</option>
                                                                                    <option value="pcs" <?= $row['satuan'] == 'pcs' ? 'selected' : '' ?>>Pcs</option>
                                                                                    <option value="bungkus" <?= $row['satuan'] == 'bungkus' ? 'selected' : '' ?>>Bungkus</option>
                                                                                    <option value="botol" <?= $row['satuan'] == 'botol' ? 'selected' : '' ?>>Botol</option>
                                                                                    <option value="kaleng" <?= $row['satuan'] == 'kaleng' ? 'selected' : '' ?>>Kaleng</option>
                                                                                    <option value="pak" <?= $row['satuan'] == 'pak' ? 'selected' : '' ?>>Pak</option>
                                                                                </select>
                                                                            </div>
                                                                            <div class="mb-3">
                                                                                <label class="form-label">Harga</label>
                                                                                <div class="input-group">
                                                                                    <span class="input-group-text bg-transparent border-warning text-warning">Rp</span>
                                                                                    <input type="number" name="harga" class="form-control" 
                                                                                           value="<?= $row['harga'] ?>" required>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>

                                                                <!-- Kolom Kanan - Informasi Tanggal -->
                                                                <div class="col-md-6">
                                                                    <div class="card bg-transparent border-warning">
                                                                        <div class="card-header bg-transparent border-warning">
                                                                            <h6 class="mb-0 text-warning">Informasi Tanggal</h6>
                                                                        </div>
                                                                        <div class="card-body">
                                                                            <div class="mb-3">
                                                                                <label class="form-label">Tanggal Masuk</label>
                                                                                <input type="date" name="tanggal_masuk" class="form-control" 
                                                                                       value="<?= date('Y-m-d', strtotime($row['tanggal_masuk'])) ?>" required>
                                                                            </div>
                                                                            <div class="mb-3">
                                                                                <label class="form-label">Tanggal Expired (Opsional)</label>
                                                                                <input type="date" name="tanggal_expired" class="form-control" 
                                                                                       value="<?= !empty($row['tanggal_expired']) ? date('Y-m-d', strtotime($row['tanggal_expired'])) : '' ?>">
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                            <button type="submit" name="edit" class="btn btn-warning">Simpan Perubahan</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div class="text-info">
                                Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $entries_per_page, $total_records); ?> of <?php echo $total_records; ?> entries
                            </div>
                            <nav aria-label="Page navigation">
                                <ul class="pagination mb-0">
                                    <li class="page-item <?php echo $current_page <= 1 ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $current_page - 1; ?>&entries=<?php echo $entries_per_page; ?>" aria-label="Previous">
                                            <span aria-hidden="true">&laquo;</span>
                                        </a>
                                    </li>
                                    <?php
                                    $start_page = max(1, $current_page - 2);
                                    $end_page = min($total_pages, $current_page + 2);

                                    if ($start_page > 1) {
                                        echo '<li class="page-item"><a class="page-link" href="?page=1&entries=' . $entries_per_page . '">1</a></li>';
                                        if ($start_page > 2) {
                                            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                        }
                                    }

                                    for ($i = $start_page; $i <= $end_page; $i++) {
                                        echo '<li class="page-item ' . ($i == $current_page ? 'active' : '') . '">';
                                        echo '<a class="page-link" href="?page=' . $i . '&entries=' . $entries_per_page . '">' . $i . '</a>';
                                        echo '</li>';
                                    }

                                    if ($end_page < $total_pages) {
                                        if ($end_page < $total_pages - 1) {
                                            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                        }
                                        echo '<li class="page-item"><a class="page-link" href="?page=' . $total_pages . '&entries=' . $entries_per_page . '">' . $total_pages . '</a></li>';
                                    }
                                    ?>
                                    <li class="page-item <?php echo $current_page >= $total_pages ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $current_page + 1; ?>&entries=<?php echo $entries_per_page; ?>" aria-label="Next">
                                            <span aria-hidden="true">&raquo;</span>
                                        </a>
                                    </li>
                                </ul>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Bahan -->
<div class="modal fade" id="tambahBahanModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Bahan Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post" action="">
                <div class="modal-body">
                    <input type="hidden" name="id_bahan" value="<?= $new_id_bahan_php ?>">
                    <div class="row">
                        <!-- Kolom Kiri - Informasi Dasar -->
                        <div class="col-md-6">
                            <div class="card bg-transparent border-warning mb-3">
                                <div class="card-header bg-transparent border-warning">
                                    <h6 class="mb-0 text-warning">Informasi Dasar</h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label">ID Bahan</label>
                                        <input type="text" class="form-control" value="<?= $new_id_bahan_php ?>" readonly>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Nama Bahan</label>
                                        <input type="text" name="nama_bahan" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Satuan</label>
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
                                </div>
                            </div>
                        </div>

                        <!-- Kolom Kanan - Informasi Stok & Harga -->
                        <div class="col-md-6">
                            <div class="card bg-transparent border-warning mb-3">
                                <div class="card-header bg-transparent border-warning">
                                    <h6 class="mb-0 text-warning">Stok & Harga</h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label">Stok</label>
                                        <input type="number" name="stok" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Harga</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-transparent border-warning text-warning">Rp</span>
                                            <input type="number" name="harga" class="form-control" required>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Informasi Tanggal -->
                            <div class="card bg-transparent border-warning">
                                <div class="card-header bg-transparent border-warning">
                                    <h6 class="mb-0 text-warning">Informasi Tanggal</h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label">Tanggal Masuk</label>
                                        <input type="date" name="tanggal_masuk" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Tanggal Expired (Opsional)</label>
                                        <input type="date" name="tanggal_expired" class="form-control">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="submit" class="btn btn-warning">Tambah Bahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const table = document.getElementById('tabelBahan');
        const headers = table.querySelectorAll('th.sortable');
        let currentSort = {
            column: null,
            direction: 'asc'
        };

        headers.forEach(header => {
            header.addEventListener('click', () => {
                const column = header.dataset.sort;
                const direction = currentSort.column === column && currentSort.direction === 'asc' ? 'desc' : 'asc';

                // Reset all headers
                headers.forEach(h => {
                    h.classList.remove('asc', 'desc');
                });

                // Set current sort
                header.classList.add(direction);
                currentSort = {
                    column,
                    direction
                };

                // Sort the table
                const tbody = table.querySelector('tbody');
                const rows = Array.from(tbody.querySelectorAll('tr'));

                rows.sort((a, b) => {
                    let aValue = a.querySelector(`td:nth-child(${Array.from(header.parentNode.children).indexOf(header) + 1})`).dataset.value;
                    let bValue = b.querySelector(`td:nth-child(${Array.from(header.parentNode.children).indexOf(header) + 1})`).dataset.value;

                    if (direction === 'asc') {
                        return aValue > bValue ? 1 : -1;
                    } else {
                        return aValue < bValue ? 1 : -1;
                    }
                });

                // Reorder rows
                rows.forEach(row => tbody.appendChild(row));
            });
        });
    });

    // Entries per page change handler
    document.getElementById('entriesPerPage').addEventListener('change', function() {
        window.location.href = '?page=1&entries=' + this.value;
    });

    // Fungsi konfirmasi hapus dengan SweetAlert2
    function konfirmasiHapus(id) {
        Swal.fire({
            title: 'Apakah Anda yakin?',
            text: "Data yang dihapus tidak dapat dikembalikan!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal',
            customClass: {
                popup: 'swal2-popup',
                confirmButton: 'swal2-confirm',
                cancelButton: 'swal2-cancel'
            },
            buttonsStyling: false,
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'bahan.php?action=hapus&id=' + id;
            }
        });
    }
</script>

<?php include '../includes/footer.php'; ?> 