<?php
include '../includes/config.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // Hapus dulu data bahan_masuk yang terkait
    $deleteMasuk = "DELETE FROM bahan_masuk WHERE id_bahan = '$id'";
    mysqli_query($conn, $deleteMasuk);

    // Baru hapus dari tabel bahan
    $deleteBahan = "DELETE FROM bahan WHERE id_bahan = '$id'";
    mysqli_query($conn, $deleteBahan);

    header("Location: bahan.php");
    exit;
} else {
    echo "ID bahan tidak ditemukan.";
}
?>
