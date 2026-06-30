<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_GET['collapsed'])) {
    $_SESSION['sidebar_collapsed'] = $_GET['collapsed'] == '1';
    echo 'OK';
} else {
    echo 'Error';
}
?>