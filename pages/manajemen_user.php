<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/user_functions.php';
require_once '../includes/access_control.php';

// Cek login dan akses
requireLogin();
checkRole('admin');

// Proses tambah user
if (isset($_POST['submit'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);

    $query = "INSERT INTO users (username, password_hash, nama_lengkap, email, no_telp, role) 
              VALUES ('$username', '$password', '$nama_lengkap', '$email', '$phone', '$role')";

    if (mysqli_query($conn, $query)) {
        echo "
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: 'User berhasil ditambahkan!',
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    window.location='manajemen_user.php';
                });
            });
        </script>";
    } else {
        echo "
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Oops!',
                    text: 'Gagal menambahkan user!',
                    timer: 2000,
                    showConfirmButton: false
                });
            });
        </script>";
    }
}

// Proses update user
if (isset($_POST['edit'])) {
    $id = mysqli_real_escape_string($conn, $_POST['id']);
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);

    $query = "UPDATE users SET 
              nama_lengkap = '$nama_lengkap',
              email = '$email',
              no_telp = '$phone',
              role = '$role'
              WHERE id_user = '$id'";

    if (mysqli_query($conn, $query)) {
        echo "
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: 'Data user berhasil diperbarui!',
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    window.location='manajemen_user.php';
                });
            });
        </script>";
    } else {
        echo "
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Oops!',
                    text: 'Gagal memperbarui data user!',
                    timer: 2000,
                    showConfirmButton: false
                });
            });
        </script>";
    }
}

// Proses update password
if (isset($_POST['update_password'])) {
    $id = mysqli_real_escape_string($conn, $_POST['id']);
    $new_password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);

    $query = "UPDATE users SET password_hash = '$new_password' WHERE id_user = '$id'";

    if (mysqli_query($conn, $query)) {
        echo "
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: 'Password berhasil diperbarui!',
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    window.location='manajemen_user.php';
                });
            });
        </script>";
    } else {
        echo "
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Oops!',
                    text: 'Gagal memperbarui password!',
                    timer: 2000,
                    showConfirmButton: false
                });
            });
        </script>";
    }
}

// Proses hapus user
if (isset($_GET['action']) && $_GET['action'] == 'hapus' && isset($_GET['id'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    
    // Cek apakah user mencoba menghapus dirinya sendiri
    if ($id == $_SESSION['user_id']) {
        $_SESSION['error'] = 'Anda tidak dapat menghapus akun Anda sendiri!';
        header('Location: manajemen_user.php');
        exit();
    }
    
    $query = "DELETE FROM users WHERE id_user = '$id'";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['success'] = 'User berhasil dihapus!';
        header('Location: manajemen_user.php');
        exit();
    } else {
        $_SESSION['error'] = 'Gagal menghapus user!';
        header('Location: manajemen_user.php');
        exit();
    }
}

// Ambil semua user
$query = "SELECT * FROM users ORDER BY CASE WHEN role = 'admin' THEN 0 ELSE 1 END, username ASC";
$users = mysqli_query($conn, $query);

// Include header
include '../includes/header.php';
?>

<!-- SweetAlert2 CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<!-- SweetAlert2 JS -->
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

    .card-header {
        border-bottom: 2px solid rgb(224, 224, 26) !important;
    }

    .card-title {
        color: rgb(224, 224, 26) !important;
        font-family: "eFootball-Stencil", sans-serif;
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

    .table-container {
        border-radius: 15px;
        padding: 1rem;
        margin: 0 1rem;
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

    .modal-content {
        background: rgba(13, 13, 97, 0.95);
        border: 3px solid rgb(224, 224, 26);
        border-radius: 12px;
    }

    .modal-header {
        border-bottom: 2px solid rgb(224, 224, 26);
    }

    .modal-footer {
        border-top: 2px solid rgb(224, 224, 26);
    }

    .modal-title {
        color: rgb(224, 224, 26);
        font-family: "eFootball-Stencil", sans-serif;
    }

    .form-label {
        color: rgb(224, 224, 26);
    }

    .form-control, .form-select {
        background-color: rgba(255, 255, 255, 0.9);
        border: 2px solid rgb(224, 224, 26);
        color: rgb(13, 13, 97);
    }

    .form-control:focus, .form-select:focus {
        background-color: #fff;
        border-color: rgb(224, 224, 26);
        box-shadow: 0 0 0 0.25rem rgba(224, 224, 26, 0.25);
        color: rgb(13, 13, 97);
    }

    .form-control::placeholder {
        color: rgba(13, 13, 97, 0.6);
    }

    .btn-secondary {
        background-color: #6c757d;
        color: #fff;
    }

    .btn-secondary:hover {
        background-color: #5c636a;
        color: #fff;
    }

    .modal-body p {
        color: rgb(224, 224, 26) !important;
    }

    .card-header h5 {
        color: rgb(224, 224, 26);
        font-family: "eFootball-Bold", sans-serif;
    }

    .alert {
        background: rgba(13, 13, 97, 0.9);
        border: 2px solid rgb(224, 224, 26);
        color: rgb(224, 224, 26);
    }

    .alert-danger {
        background: rgba(220, 53, 69, 0.9);
        border-color: #dc3545;
        color: #fff;
    }

    .alert-success {
        background: rgba(25, 135, 84, 0.9);
        border-color: #198754;
        color: #fff;
    }

    /* Password Toggle Icon */
    .password-toggle {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        cursor: pointer;
        color: rgb(13, 13, 97);
        z-index: 10;
    }

    .password-field {
        position: relative;
    }

    .password-field .form-control {
        padding-right: 40px;
    }

    .btn-close {
        filter: invert(1) grayscale(100%) brightness(200%);
        opacity: 1;
    }

    .btn-close:hover {
        opacity: 0.75;
    }

    /* Tambahkan style untuk tombol close yang lebih spesifik */
    .modal .btn-close {
        filter: invert(1) sepia(100%) saturate(10000%) hue-rotate(0deg);
        opacity: 1;
    }

    .modal .btn-close:hover {
        opacity: 0.75;
    }

    /* Makeover modal tambah/edit user */
    .modal .modal-dialog {
        display: flex;
        align-items: center;
        justify-content: center;
        max-width: 420px;
        width: 98vw;
    }
    .modal .modal-content,
    .modal .modal-header,
    .modal .modal-body,
    .modal .modal-footer {
        background: rgb(13, 13, 97) !important;
        color: rgb(224, 224, 26) !important;
        border: none !important;
        border-radius: 8px !important;
        box-shadow: none !important;
    }
    .modal .modal-header,
    .modal .modal-footer {
        border-color: rgb(224, 224, 26) !important;
    }
    .modal .modal-header {
        border-bottom: 2px solid rgb(224, 224, 26) !important;
        border-bottom-left-radius: 0 !important;
        border-bottom-right-radius: 0 !important;
    }
    .modal .modal-footer {
        border-top: 2px solid rgb(224, 224, 26) !important;
        border-top-left-radius: 0 !important;
        border-top-right-radius: 0 !important;
    }
    .modal .modal-title,
    .modal .form-label,
    .modal label {
        color: rgb(224, 224, 26) !important;
    }
    .modal .form-control,
    .modal .form-select {
        background: rgb(13, 13, 97) !important;
        color: rgb(224, 224, 26) !important;
        border: 2px solid rgb(224, 224, 26) !important;
        border-radius: 6px !important;
    }
    .modal .form-control:focus,
    .modal .form-select:focus {
        background: rgb(13, 13, 97) !important;
        color: rgb(224, 224, 26) !important;
        border-color: rgb(224, 224, 26) !important;
        box-shadow: 0 0 0 0.15rem rgba(224, 224, 26, 0.25) !important;
    }
    .modal .form-control::placeholder {
        color: rgba(224, 224, 26, 0.5) !important;
    }
    .modal .btn-secondary {
        background: none !important;
        color: rgb(224, 224, 26) !important;
        border: none !important;
        font-weight: bold !important;
        box-shadow: none !important;
    }
    .modal .btn-warning {
        background: rgb(224, 224, 26) !important;
        color: rgb(13, 13, 97) !important;
        border: none !important;
        font-weight: bold !important;
        box-shadow: none !important;
    }
    .modal .modal-content {
        max-height: 95vh;
        overflow-y: auto;
    }
    .modal .modal-body {
        max-height: none;
        overflow-y: visible;
        padding-bottom: 1rem;
    }

    .modal-backdrop.show {
        backdrop-filter: blur(5px);
        -webkit-backdrop-filter: blur(5px);
        background-color: rgba(0,0,0,0.4) !important;
    }

    /* Custom SweetAlert2 style for biru-kuning */
    .swal2-popup.tambah-produk-modal {
      background: rgb(13, 13, 97) !important;
      color: rgb(224, 224, 26) !important;
      border: none !important;
      border-radius: 8px !important;
      max-width: 420px;
      width: 98vw;
      font-family: 'eFootball-Regular', sans-serif;
    }
    .swal2-popup.tambah-produk-modal .swal2-title {
      color: rgb(224, 224, 26) !important;
      font-family: 'eFootball-Stencil', sans-serif;
    }
    .swal2-popup.tambah-produk-modal label,
    .swal2-popup.tambah-produk-modal .form-label {
      color: rgb(224, 224, 26) !important;
    }
    .swal2-popup.tambah-produk-modal input,
    .swal2-popup.tambah-produk-modal select {
      background: rgb(13, 13, 97) !important;
      color: rgb(224, 224, 26) !important;
      border: 2px solid rgb(224, 224, 26) !important;
      border-radius: 6px !important;
    }
    .swal2-popup.tambah-produk-modal input:focus,
    .swal2-popup.tambah-produk-modal select:focus {
      background: rgb(13, 13, 97) !important;
      color: rgb(224, 224, 26) !important;
      border-color: rgb(224, 224, 26) !important;
      box-shadow: 0 0 0 0.15rem rgba(224, 224, 26, 0.25) !important;
    }
    .swal2-popup.tambah-produk-modal ::placeholder {
      color: rgba(224, 224, 26, 0.5) !important;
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
    .swal2-popup.tambah-produk-modal .swal2-actions {
      gap: 8px;
    }
    .swal2-popup.tambah-produk-modal .swal2-confirm.btn-danger {
      background: #dc3545 !important;
      color: #fff !important;
    }
</style>

<main>
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="table-container">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2>Kelola User</h2>
                        <button type="button" class="btn btn-warning" onclick="showTambahUserModal()">
                            <i class="bi bi-plus-circle-fill"></i> Tambah User
                        </button>
                    </div>

                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <?php if (isset($success)): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>

                    <!-- Tabel User -->
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">Daftar User</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Username</th>
                                            <th>Nama Lengkap</th>
                                            <th>Role</th>
                                            <th>Email</th>
                                            <th>No. Telepon</th>
                                            <th>Tanggal Dibuat</th>
                                            <th class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($user = mysqli_fetch_assoc($users)): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                                <td><?php echo htmlspecialchars($user['nama_lengkap']); ?></td>
                                                <td><?php echo ucfirst($user['role']); ?></td>
                                                <td><?php echo htmlspecialchars($user['email'] ?? '-'); ?></td>
                                                <td><?php echo htmlspecialchars($user['no_telp'] ?? '-'); ?></td>
                                                <td><?php echo date('d/m/Y | H:i', strtotime($user['created_at'])); ?></td>
                                                <td class="text-center">
                                                    <div class="btn-group">
                                                        <button type="button" class="btn btn-sm btn-warning" onclick='showEditUserModal({
                                                            id: "<?php echo $user['id_user']; ?>",
                                                            username: "<?php echo htmlspecialchars($user['username'], ENT_QUOTES); ?>",
                                                            nama_lengkap: "<?php echo htmlspecialchars($user['nama_lengkap'], ENT_QUOTES); ?>",
                                                            email: "<?php echo htmlspecialchars($user['email'] ?? '', ENT_QUOTES); ?>",
                                                            phone: "<?php echo htmlspecialchars($user['no_telp'] ?? '', ENT_QUOTES); ?>",
                                                            role: "<?php echo $user['role']; ?>"
                                                        })'>
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-info" 
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#passwordModal<?php echo $user['id_user']; ?>">
                                                            <i class="fas fa-key"></i>
                                                        </button>
                                                        <?php if ($user['role'] !== 'admin'): ?>
                                                        <button type="button" class="btn btn-sm btn-danger" onclick="showDeleteUserModal('<?php echo $user['id_user']; ?>')">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>

                                            <!-- Modal Edit -->
                                            <div class="modal fade" id="editModal<?php echo $user['id_user']; ?>" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Edit User</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <form method="POST" action="">
                                                            <div class="modal-body">
                                                                <input type="hidden" name="id" value="<?php echo $user['id_user']; ?>">
                                                                <div class="mb-3">
                                                                    <label class="form-label">Username</label>
                                                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" readonly>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label">Nama Lengkap</label>
                                                                    <input type="text" class="form-control" name="nama_lengkap" 
                                                                           value="<?php echo htmlspecialchars($user['nama_lengkap']); ?>" required>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label">Email</label>
                                                                    <input type="email" class="form-control" name="email" 
                                                                           value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label">No. Telepon</label>
                                                                    <input type="text" class="form-control" name="phone" 
                                                                           value="<?php echo htmlspecialchars($user['no_telp'] ?? ''); ?>">
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label">Role</label>
                                                                    <select class="form-select" name="role" required>
                                                                        <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                                                        <option value="manajer" <?php echo $user['role'] == 'manajer' ? 'selected' : ''; ?>>Manajer</option>
                                                                        <option value="kasir" <?php echo $user['role'] == 'kasir' ? 'selected' : ''; ?>>Kasir</option>
                                                                    </select>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                                <button type="submit" name="edit" class="btn btn-warning">Simpan</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Modal Password -->
                                            <div class="modal fade" id="passwordModal<?php echo $user['id_user']; ?>" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Update Password</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <form method="POST" action="">
                                                            <div class="modal-body">
                                                                <input type="hidden" name="id" value="<?php echo $user['id_user']; ?>">
                                                                <div class="mb-3">
                                                                    <label class="form-label">Password Baru</label>
                                                                    <div class="password-field position-relative">
                                                                        <input type="password" class="form-control" name="new_password" id="new_password" required>
                                                                        <i class="bi bi-eye-slash password-toggle position-absolute" style="right: 10px; top: 50%; transform: translateY(-50%); cursor: pointer; z-index: 10;"></i>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                                <button type="submit" name="update_password" class="btn btn-warning">Update Password</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Inisialisasi semua modal
document.addEventListener('DOMContentLoaded', function() {
    var modals = document.querySelectorAll('.modal');
    modals.forEach(function(modal) {
        new bootstrap.Modal(modal);
    });

    // Inisialisasi password toggle untuk semua input password
    const passwordToggles = document.querySelectorAll('.password-toggle');
    passwordToggles.forEach(toggle => {
        toggle.addEventListener('click', function() {
            const input = this.previousElementSibling;
            if (input.type === 'password') {
                input.type = 'text';
                this.classList.remove('bi-eye-slash');
                this.classList.add('bi-eye');
            } else {
                input.type = 'password';
                this.classList.remove('bi-eye');
                this.classList.add('bi-eye-slash');
            }
        });
    });
});

function showTambahUserModal() {
    Swal.fire({
        title: '<span style="color: rgb(224,224,26)">Tambah User Baru</span>',
        html: `
            <form id="tambahUserForm" class="text-start">
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" name="username" id="username" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" name="password" id="password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" id="nama_lengkap" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" name="email" id="email" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="phone" class="form-label">Nomor Telepon</label>
                    <input type="text" name="phone" id="phone" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="role" class="form-label">Role</label>
                    <select name="role" id="role" class="form-select" required>
                        <option value="">-- Pilih Role --</option>
                        <option value="admin">Admin</option>
                        <option value="manajer">Manajer</option>
                        <option value="kasir">Kasir</option>
                    </select>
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
            const form = document.getElementById('tambahUserForm');
            const formData = new FormData(form);
            if (!formData.get('username') || !formData.get('password') || !formData.get('nama_lengkap') || !formData.get('email') || !formData.get('phone') || !formData.get('role')) {
                Swal.showValidationMessage('Semua field wajib diisi!');
                setTimeout(() => { Swal.resetValidationMessage(); }, 1500);
                return false;
            }
            formData.append('submit', '1');
            return fetch('manajemen_user.php', {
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
                text: 'User berhasil ditambahkan!',
                timer: 2000,
                showConfirmButton: false
            }).then(() => {
                window.location.reload();
            });
        }
    });
}

function showEditUserModal(data) {
    Swal.fire({
        title: '<span style="color: rgb(224,224,26)">Edit User</span>',
        html: `
            <form id="editUserForm" class="text-start">
                <input type="hidden" name="id" value="${data.id}">
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" class="form-control" value="${data.username}" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" class="form-control" name="nama_lengkap" value="${data.nama_lengkap}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" name="email" value="${data.email}">
                </div>
                <div class="mb-3">
                    <label class="form-label">No. Telepon</label>
                    <input type="text" class="form-control" name="phone" value="${data.phone}">
                </div>
                <div class="mb-3">
                    <label class="form-label">Role</label>
                    <select class="form-select" name="role" required>
                        <option value="admin" ${data.role === 'admin' ? 'selected' : ''}>Admin</option>
                        <option value="manajer" ${data.role === 'manajer' ? 'selected' : ''}>Manajer</option>
                        <option value="kasir" ${data.role === 'kasir' ? 'selected' : ''}>Kasir</option>
                    </select>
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
            const form = document.getElementById('editUserForm');
            const formData = new FormData(form);
            if (!formData.get('nama_lengkap') || !formData.get('email') || !formData.get('phone') || !formData.get('role')) {
                Swal.showValidationMessage('Semua field wajib diisi!');
                setTimeout(() => { Swal.resetValidationMessage(); }, 1500);
                return false;
            }
            formData.append('edit', '1');
            return fetch('manajemen_user.php', {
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
                text: 'Data user berhasil diperbarui!',
                timer: 2000,
                showConfirmButton: false
            }).then(() => {
                window.location.reload();
            });
        }
    });
}

function showDeleteUserModal(id) {
    Swal.fire({
        title: '<span style="color: rgb(224,224,26)">Hapus User</span>',
        html: '<p style="color:rgb(224,224,26);margin-bottom:0">Apakah Anda yakin ingin menghapus user ini?</p>',
        showCancelButton: true,
        confirmButtonText: 'Hapus',
        cancelButtonText: 'Batal',
        customClass: {
            popup: 'swal2-popup tambah-produk-modal',
            confirmButton: 'swal2-confirm btn-danger',
            cancelButton: 'swal2-cancel'
        },
        buttonsStyling: false,
        reverseButtons: true,
    }).then((result) => {
        if (result.isConfirmed) {
            window.location = 'manajemen_user.php?action=hapus&id=' + id;
        }
    });
}
</script>

<!-- Bootstrap Icons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">

<?php
// Include footer
include '../includes/footer.php';
?> 