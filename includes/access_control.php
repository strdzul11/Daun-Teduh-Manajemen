<?php
// Daftar hak akses untuk setiap role (Sesuai PDF Bab V - RBAC)
$access_control = [
    'admin' => [
        'dashboard' => true,
        'manajemen_user' => true,
        'kategori' => true,
        'produk' => true,
        'stok' => true,
        'transaksi' => true,
        'laporan' => true,
        'crm' => true,
        'pengaturan' => true
    ],
    'manajer' => [
        'dashboard' => true,
        'manajemen_user' => false,
        'kategori' => true,      // read-only diatur di halaman
        'produk' => true,        // read-only diatur di halaman
        'stok' => true,          // read-only diatur di halaman
        'transaksi' => false,
        'laporan' => true,
        'crm' => true,
        'pengaturan' => false
    ],
    'kasir' => [
        'dashboard' => true,
        'manajemen_user' => false,
        'kategori' => false,
        'produk' => true,        // hanya melihat produk
        'stok' => true,          // hanya melihat stok bahan
        'transaksi' => true,
        'laporan' => false,
        'crm' => false,
        'pengaturan' => false
    ]
];

// Fungsi untuk mengecek akses
function checkAccess($page) {
    global $access_control;
    
    // Jika user belum login, redirect ke halaman login
    if (!isset($_SESSION['role'])) {
        header("Location: ../auth/login.php");
        exit;
    }
    
    $role = $_SESSION['role'];
    
    // Jika role tidak ada dalam daftar akses
    if (!isset($access_control[$role])) {
        header("Location: ../pages/unauthorized.php");
        exit;
    }
    
    // Jika halaman tidak ada dalam daftar akses role
    if (!isset($access_control[$role][$page]) || !$access_control[$role][$page]) {
        header("Location: ../pages/unauthorized.php");
        exit;
    }
    
    return true;
}

// Fungsi untuk mengecek apakah user memiliki akses ke halaman tertentu
function hasAccess($page) {
    global $access_control;
    
    if (!isset($_SESSION['role'])) {
        return false;
    }
    
    $role = $_SESSION['role'];
    
    return isset($access_control[$role][$page]) && $access_control[$role][$page];
}

// Fungsi untuk mendapatkan daftar menu yang dapat diakses
function getAccessibleMenus() {
    global $access_control;
    
    if (!isset($_SESSION['role'])) {
        return [];
    }
    
    $role = $_SESSION['role'];
    
    if (!isset($access_control[$role])) {
        return [];
    }
    
    return array_filter($access_control[$role], function($hasAccess) {
        return $hasAccess;
    });
}
?> 