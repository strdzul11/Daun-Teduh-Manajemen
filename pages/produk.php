<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/user_functions.php';
require_once '../includes/access_control.php';

// Cek login dan akses
requireLogin();
checkAccess('produk');

// Ambil data user
$user_id = $_SESSION['user_id'];
$user_data = getUserById($conn, $user_id);

// Set welcome message berdasarkan waktu
$hour = date('H');
if ($hour >= 5 && $hour < 12) {
    $greeting = "Selamat Pagi";
} elseif ($hour >= 12 && $hour < 15) {
    $greeting = "Selamat Siang";
} elseif ($hour >= 15 && $hour < 19) {
    $greeting = "Selamat Sore";
} else {
    $greeting = "Selamat Malam";
}

// Proses tambah produk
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

// Tambahkan logika untuk memproses edit produk di bagian atas file setelah logika tambah produk
if (isset($_POST['edit'])) {
    $id_produk = mysqli_real_escape_string($conn, $_POST['id_produk']);
    $nama = mysqli_real_escape_string($conn, $_POST['nama_produk']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $harga_hot = !empty($_POST['harga_hot']) ? (int) $_POST['harga_hot'] : null;
    $harga_ice = !empty($_POST['harga_ice']) ? (int) $_POST['harga_ice'] : null;

    $query = "UPDATE produk SET 
              nama_produk = '$nama',
              kategori = '$kategori',
              harga_hot = " . ($harga_hot !== null ? $harga_hot : "NULL") . ",
              harga_ice = " . ($harga_ice !== null ? $harga_ice : "NULL") . "
              WHERE id_produk = '$id_produk'";

    if (mysqli_query($conn, $query)) {
        echo "
        <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: 'Produk berhasil diperbarui!',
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
                text: 'Gagal memperbarui produk!',
            });
        </script>";
    }
}

// Include header
include '../includes/header.php';
?>

<!-- Tambahkan DataTables CSS dan SweetAlert2 -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php
// Proses hapus produk
if (isset($_GET['action']) && $_GET['action'] == 'hapus' && isset($_GET['id'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    
    $query = "DELETE FROM produk WHERE id_produk = '$id'";
    
    if (mysqli_query($conn, $query)) {
        echo "
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: 'Produk berhasil dihapus!',
                timer: 2000,
                showConfirmButton: false
            }).then(() => {
                window.location='produk.php';
            });
        </script>";
        exit();
    } else {
        echo "
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Oops!',
                text: 'Gagal menghapus produk!',
                timer: 2000,
                showConfirmButton: false
            });
        </script>";
        exit();
    }
}

// Query untuk mengambil semua produk
$query = "SELECT * FROM produk ORDER BY nama_produk ASC";
$result = mysqli_query($conn, $query);

// Cek jika query gagal
if (!$result) {
    die("Error: " . mysqli_error($conn));
}

// Pagination settings
$entries_per_page = isset($_GET['entries']) ? (int)$_GET['entries'] : 10;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$total_records = mysqli_num_rows($result);
$total_pages = ceil($total_records / $entries_per_page);
$offset = ($current_page - 1) * $entries_per_page;

// Get paginated data
$query .= " LIMIT $offset, $entries_per_page";
$result = mysqli_query($conn, $query);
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
        scrollbar-width: none;
        -ms-overflow-style: none;
    }

    .card {
        background: rgb(13, 13, 97);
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
        /* text-shadow: 2px 2px 0px rgb(224, 224, 26); */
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
        border-color: rgba(249, 249, 10, 0.3);
        color: rgba(249, 249, 10, 0.3);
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
        box-shadow: 0 0 0 0.25rem rgba(249, 249, 10, 0.25);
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
        padding: 0.5rem;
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
        padding: 0.75rem;
    }

    .mb-4 {
        margin-bottom: 0.75rem !important;
    }

    .mb-3 {
        margin-bottom: 0.5rem !important;
    }

    .mt-3 {
        margin-top: 0.5rem !important;
    }

    .mt-4 {
        margin-top: 0.75rem !important;
    }

    main {
        padding-top: 0.5rem;
    }

    .container-fluid {
        padding-top: 0;
    }

    /* Modal Styling */
    .modal-content {
        background: rgba(4, 4, 148, 0.95);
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
        background-color: rgba(4, 4, 148, 0.8);
        border: 2px solid rgb(224, 224, 26);
        color: rgb(224, 224, 26);
        border-radius: 8px;
    }

    .form-control:focus {
        background-color: rgba(4, 4, 148, 0.9);
        border-color: rgb(224, 224, 26);
        color: rgb(224, 224, 26);
        box-shadow: 0 0 0 0.25rem rgba(249, 249, 10, 0.25);
    }

    .form-control::placeholder {
        color: rgba(249, 249, 10, 0.5);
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

    .swal2-popup.tambah-produk-modal {
        background: rgb(13, 13, 97) !important;
        color: rgb(224, 224, 26) !important;
        max-width: 520px !important;
        width: 98vw !important;
        padding: 1.5rem !important;
        overflow: visible !important;
        transform: scale(1);
        transform-origin: center;
    }
    .swal2-popup.tambah-produk-modal .card,
    .swal2-popup.tambah-produk-modal .card-header,
    .swal2-popup.tambah-produk-modal .card-body,
    .swal2-popup.tambah-produk-modal .form-control,
    .swal2-popup.tambah-produk-modal .form-select,
    .swal2-popup.tambah-produk-modal .input-group-text {
        background: rgb(13, 13, 97) !important;
        color: rgb(224, 224, 26) !important;
        border-color: rgb(224, 224, 26) !important;
        border-radius: 6px !important;
    }
    .swal2-popup.tambah-produk-modal .form-control::placeholder {
        color: rgba(224, 224, 26, 0.5) !important;
    }
    .swal2-popup.tambah-produk-modal label,
    .swal2-popup.tambah-produk-modal .form-label,
    .swal2-popup.tambah-produk-modal .card-header,
    .swal2-popup.tambah-produk-modal h6 {
        color: rgb(224, 224, 26) !important;
    }
    .swal2-popup.tambah-produk-modal .swal2-actions {
        gap: 16px !important;
        margin-top: 18px !important;
    }
    .swal2-popup.tambah-produk-modal .swal2-cancel {
        background: none !important;
        color: rgb(224, 224, 26) !important;
        border: none !important;
        font-weight: bold !important;
        box-shadow: none !important;
    }
    .swal2-popup.tambah-produk-modal .swal2-confirm {
        background: rgb(224, 224, 26) !important;
        color: rgb(13, 13, 97) !important;
        border: none !important;
        font-weight: bold !important;
        box-shadow: none !important;
    }
    .swal2-popup.tambah-produk-modal .swal2-validation-message {
        min-height: 22px;
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    @media (max-width: 800px) {
        .swal2-popup.tambah-produk-modal {
            max-width: 99vw !important;
            width: 99vw !important;
            padding: 0.5rem !important;
        }
    }
    .modal-backdrop.show {
        backdrop-filter: blur(5px);
        -webkit-backdrop-filter: blur(5px);
        background-color: rgba(0,0,0,0.4) !important;
    }
    .swal2-popup.tambah-produk-modal .card-header {
        border-bottom-left-radius: 0 !important;
        border-bottom-right-radius: 0 !important;
    }
</style>

<main>
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="table-container">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2>Kelola Produk</h2>
                        <?php if (isAdmin()): ?>
                        <button type="button" class="btn btn-warning" onclick="showTambahProdukModal()">
                            <i class="bi bi-plus-circle-fill"></i> Tambah Produk
                        </button>
                        <?php endif; ?>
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
                                <table class="table table-hover" id="productTable">
                                    <thead>
                                        <tr>
                                            <th class="sortable" data-sort="id_produk">ID Produk<i class="bi bi-arrow-down-up"></i></th>
                                            <th class="sortable" data-sort="nama_produk">Nama Produk <i class="bi bi-arrow-down-up"></i></th>
                                            <th class="sortable" data-sort="kategori">Kategori <i class="bi bi-arrow-down-up"></i></th>
                                            <th class="sortable" data-sort="harga_hot">Harga Hot <i class="bi bi-arrow-down-up"></i></th>
                                            <th class="sortable" data-sort="harga_ice">Harga Ice <i class="bi bi-arrow-down-up"></i></th>
                                            <?php if (isAdmin()): ?>
                                            <th>Aksi</th>
                                            <?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        if (mysqli_num_rows($result) > 0):
                                            while ($row = mysqli_fetch_assoc($result)): 
                                        ?>
                                            <tr>
                                                <td><?php echo $row['id_produk']; ?></td>
                                                <td><?php echo htmlspecialchars($row['nama_produk']); ?></td>
                                                <td><?php echo htmlspecialchars($row['kategori']); ?></td>
                                                <td data-value="<?php echo $row['harga_hot']; ?>">
                                                    <?php echo $row['harga_hot'] ? 'Rp ' . number_format($row['harga_hot'], 0, ',', '.') : '-'; ?>
                                                </td>
                                                <td data-value="<?php echo $row['harga_ice']; ?>">
                                                    <?php echo $row['harga_ice'] ? 'Rp ' . number_format($row['harga_ice'], 0, ',', '.') : '-'; ?>
                                                </td>
                                                <?php if (isAdmin()): ?>
                                                <td>
                                                    <div class="btn-group">
                                                        <button type="button" class="btn btn-sm btn-warning"
                                                            onclick='showEditProdukModal({
                                                                id_produk: "<?php echo $row['id_produk']; ?>",
                                                                nama_produk: "<?php echo htmlspecialchars($row['nama_produk'], ENT_QUOTES); ?>",
                                                                kategori: "<?php echo htmlspecialchars($row['kategori'], ENT_QUOTES); ?>",
                                                                harga_hot: "<?php echo $row['harga_hot']; ?>",
                                                                harga_ice: "<?php echo $row['harga_ice']; ?>"
                                                            })'>
                                                            <i class="fas fa-pen-to-square"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-danger" 
                                                                onclick="konfirmasiHapus('<?php echo $row['id_produk']; ?>')">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php 
                                            endwhile;
                                        else:
                                        ?>
                                            <tr>
                                                <td colspan="6" class="text-center">Belum ada produk yang tersedia.</td>
                                            </tr>
                                        <?php endif; ?>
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
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const table = document.getElementById('productTable');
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
            currentSort = { column, direction };
            
            // Sort the table
            const tbody = table.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr'));
            
            rows.sort((a, b) => {
                let aValue = a.querySelector(`td:nth-child(${Array.from(header.parentNode.children).indexOf(header) + 1})`).textContent;
                let bValue = b.querySelector(`td:nth-child(${Array.from(header.parentNode.children).indexOf(header) + 1})`).textContent;
                
                // For price columns, use data-value attribute
                if (column === 'harga_hot' || column === 'harga_ice') {
                    aValue = parseFloat(a.querySelector(`td:nth-child(${Array.from(header.parentNode.children).indexOf(header) + 1})`).dataset.value);
                    bValue = parseFloat(b.querySelector(`td:nth-child(${Array.from(header.parentNode.children).indexOf(header) + 1})`).dataset.value);
                }
                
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
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'produk.php?action=hapus&id=' + id;
        }
    });
}

// Function to show tambah produk modal using SweetAlert2
function showTambahProdukModal() {
    Swal.fire({
        title: '<span style="color: rgb(224,224,26)">Tambah Produk Baru</span>',
        html: `
            <form id="tambahProdukForm" class="text-start">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">Informasi Produk</h6>
                    </div>
                    <div class="card-body">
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
                    </div>
                </div>
            </form>
        `,
        showCancelButton: true,
        confirmButtonText: 'Tambah',
        cancelButtonText: 'Batal',
        customClass: {
            popup: 'swal2-popup tambah-produk-modal',
            confirmButton: 'swal2-confirm',
            cancelButton: 'swal2-cancel'
        },
        buttonsStyling: false,
        reverseButtons: true,
        preConfirm: () => {
            const form = document.getElementById('tambahProdukForm');
            const formData = new FormData(form);
            if (!formData.get('nama_produk') || !formData.get('kategori')) {
                Swal.showValidationMessage('Nama Produk dan Kategori harus diisi');
                setTimeout(() => { Swal.resetValidationMessage(); }, 1500);
                return false;
            }
            formData.append('submit', '1');
            return fetch('produk.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.text();
            })
            .catch(error => {
                Swal.showValidationMessage(`Request failed: ${error}`);
                setTimeout(() => { Swal.resetValidationMessage(); }, 1500);
            });
        }
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: 'Produk berhasil ditambahkan!',
                timer: 2000,
                showConfirmButton: false
            }).then(() => {
                window.location.reload();
            });
        }
    });
}

function showEditProdukModal(data) {
    Swal.fire({
        title: '<span style="color: rgb(224,224,26)">Edit Produk</span>',
        html: `
            <form id="editProdukForm" class="text-start">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">Informasi Produk</h6>
                    </div>
                    <div class="card-body">
                        <input type="hidden" name="id_produk" value="${data.id_produk}">
                        <div class="mb-3">
                            <label for="edit_nama_produk" class="form-label">Nama Produk</label>
                            <input type="text" name="nama_produk" id="edit_nama_produk" class="form-control" value="${data.nama_produk}" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_kategori" class="form-label">Kategori</label>
                            <select name="kategori" id="edit_kategori" class="form-select" required>
                                <option value="">-- Pilih Kategori --</option>
                                <option value="Tea" ${data.kategori === 'Tea' ? 'selected' : ''}>Tea</option>
                                <option value="Coffee" ${data.kategori === 'Coffee' ? 'selected' : ''}>Coffee</option>
                                <option value="Non Coffee" ${data.kategori === 'Non Coffee' ? 'selected' : ''}>Non Coffee</option>
                                <option value="Other Drink" ${data.kategori === 'Other Drink' ? 'selected' : ''}>Other Drink</option>
                                <option value="Main Course" ${data.kategori === 'Main Course' ? 'selected' : ''}>Main Course</option>
                                <option value="Snack" ${data.kategori === 'Snack' ? 'selected' : ''}>Snack</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="edit_harga_hot" class="form-label">Harga Hot (opsional)</label>
                            <input type="number" name="harga_hot" id="edit_harga_hot" class="form-control" value="${data.harga_hot}" placeholder="Contoh: 15000">
                        </div>
                        <div class="mb-3">
                            <label for="edit_harga_ice" class="form-label">Harga Ice (opsional)</label>
                            <input type="number" name="harga_ice" id="edit_harga_ice" class="form-control" value="${data.harga_ice}" placeholder="Contoh: 17000">
                        </div>
                    </div>
                </div>
            </form>
        `,
        showCancelButton: true,
        confirmButtonText: 'Simpan',
        cancelButtonText: 'Batal',
        customClass: {
            popup: 'swal2-popup tambah-produk-modal',
            confirmButton: 'swal2-confirm',
            cancelButton: 'swal2-cancel'
        },
        buttonsStyling: false,
        reverseButtons: true,
        preConfirm: () => {
            const form = document.getElementById('editProdukForm');
            const formData = new FormData(form);
            if (!formData.get('nama_produk') || !formData.get('kategori')) {
                Swal.showValidationMessage('Nama Produk dan Kategori harus diisi');
                setTimeout(() => { Swal.resetValidationMessage(); }, 1500);
                return false;
            }
            formData.append('edit', '1');
            return fetch('produk.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.text();
            })
            .catch(error => {
                Swal.showValidationMessage(`Request failed: ${error}`);
                setTimeout(() => { Swal.resetValidationMessage(); }, 1500);
            });
        }
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: 'Produk berhasil diperbarui!',
                timer: 2000,
                showConfirmButton: false
            }).then(() => {
                window.location.reload();
            });
        }
    });
}
</script>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<?php
// Include footer
include '../includes/footer.php';
?>