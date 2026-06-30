<?php
include '../includes/config.php';

if (isset($_GET['id'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    $query = "DELETE FROM produk WHERE id_produk = '$id'";
    $sukses = mysqli_query($conn, $query);
}
?>

<!DOCTYPE html>
<html>
<head>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
<script>
    Swal.fire({
        icon: '<?= isset($sukses) && $sukses ? 'success' : 'error' ?>',
        title: '<?= isset($sukses) && $sukses ? 'Berhasil!' : 'Gagal!' ?>',
        text: '<?= isset($sukses) && $sukses ? 'Produk berhasil dihapus!' : 'Gagal menghapus produk!' ?>',
        timer: 2000,
        showConfirmButton: false
    }).then(() => {
        window.location.href = 'produk.php';
    });
</script>
</body>
</html>
