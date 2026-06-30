<?php
// Konfigurasi database
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'inventori_kafe';

// Koneksi ke database
$conn = mysqli_connect($host, $username, $password, $database);

// Set character set koneksi menjadi utf8mb4 untuk konsistensi
mysqli_set_charset($conn, "utf8mb4");

// Cek koneksi
if (!$conn) {
    error_log("Database connection failed: " . mysqli_connect_error());
    die("Koneksi database gagal: " . mysqli_connect_error());
}

function showAlert($message, $type = 'success') {
    echo "<div class='alert alert-$type alert-dismissible fade show' role='alert'>
            $message
            <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
          </div>";
}

// Fungsi untuk membersihkan input
function cleanInput($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return mysqli_real_escape_string($conn, $data);
}

// Fungsi untuk cek role
function checkRole($required_role) {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== $required_role) {
        error_log("Role check failed - Required: " . $required_role . ", User role: " . (isset($_SESSION['role']) ? $_SESSION['role'] : 'not set'));
        header("Location: ../pages/unauthorized.php");
        exit;
    }
}

// Fungsi untuk cek apakah user adalah admin
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Fungsi untuk cek apakah user adalah manajer
function isManajer() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'manajer';
}

// Fungsi untuk cek apakah user adalah kasir
function isKasir() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'kasir';
}

// Fungsi untuk cek apakah user adalah staff (kasir/manajer)
function isStaff() {
    return isset($_SESSION['role']) && ($_SESSION['role'] === 'kasir' || $_SESSION['role'] === 'manajer');
}

// Fungsi untuk cek apakah user sudah login
function isLoggedIn() {
    return isset($_SESSION['login']) && $_SESSION['login'] === true;
}

// Fungsi untuk memastikan user sudah login
function requireLogin() {
    if (!isLoggedIn()) {
        error_log("Login required - User not logged in");
        header("Location: ../auth/login.php");
        exit;
    }
}

// Set timezone
date_default_timezone_set('Asia/Jakarta');
?>
