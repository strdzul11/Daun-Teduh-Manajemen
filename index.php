<?php
require_once 'includes/config.php';
session_start();

if (isLoggedIn()) {
    header("Location: pages/dashboard.php");
} else {
    header("Location: auth/login.php");
}
exit;
?>