<?php
session_start();
require_once '../includes/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akses Ditolak</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .unauthorized-container {
            text-align: center;
            padding: 2rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            max-width: 500px;
            width: 90%;
        }
        .unauthorized-icon {
            font-size: 5rem;
            color: #dc3545;
            margin-bottom: 1rem;
        }
        .btn-back {
            margin-top: 1rem;
        }
    </style>
</head>
<body>
    <div class="unauthorized-container">
        <div class="unauthorized-icon">⚠️</div>
        <h1 class="mb-4">Akses Ditolak</h1>
        <p class="mb-4">Maaf, Anda tidak memiliki akses ke halaman ini. Silakan hubungi administrator jika Anda membutuhkan akses.</p>
        <?php if (isStaff()): ?>
            <a href="dashboard.php" class="btn btn-primary btn-back">Kembali ke Dashboard</a>
        <?php else: ?>
            <a href="dashboard.php" class="btn btn-primary btn-back">Kembali ke Dashboard</a>
        <?php endif; ?>
    </div>
</body>
</html> 