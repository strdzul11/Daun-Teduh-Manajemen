<?php
require_once 'includes/config.php';

// Password yang akan diverifikasi
$staff_password = 'staff123';

// Ambil data staff dari database
$query = "SELECT * FROM users WHERE role = 'staff'";
$result = mysqli_query($conn, $query);

echo "Verifikasi Password Staff:\n\n";

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        echo "Username: " . $row['username'] . "\n";
        echo "Stored Hash: " . $row['password'] . "\n";
        
        // Generate hash baru
        $new_hash = password_hash($staff_password, PASSWORD_DEFAULT);
        echo "New Hash: " . $new_hash . "\n";
        
        // Verifikasi password
        $verify = password_verify($staff_password, $row['password']);
        echo "Verification Result: " . ($verify ? "SUCCESS" : "FAILED") . "\n\n";
        
        // Update password jika verifikasi gagal
        if (!$verify) {
            $update_query = "UPDATE users SET password = '$new_hash' WHERE username = '" . $row['username'] . "'";
            if (mysqli_query($conn, $update_query)) {
                echo "Password updated for " . $row['username'] . "\n";
            } else {
                echo "Failed to update password for " . $row['username'] . "\n";
            }
        }
    }
} else {
    echo "Error: " . mysqli_error($conn);
}
?> 