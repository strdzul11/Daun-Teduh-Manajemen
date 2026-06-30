<?php
// Fungsi untuk hash password
function hashPassword($password) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    error_log("Generated hash for password: " . $hash);
    return $hash;
}

// Fungsi untuk verifikasi password
function verifyPassword($password, $hash) {
    $result = password_verify($password, $hash);
    error_log("Password verification - Input: " . $password . ", Hash: " . $hash . ", Result: " . ($result ? 'true' : 'false'));
    return $result;
}

// Fungsi untuk mendapatkan semua user
function getAllUsers($conn) {
    $query = "SELECT id_user, username, role, nama_lengkap, email, no_telp, created_at FROM users ORDER BY created_at DESC";
    $result = mysqli_query($conn, $query);
    if (!$result) {
        error_log("Error in getAllUsers: " . mysqli_error($conn));
    }
    return $result;
}

// Fungsi untuk mendapatkan user berdasarkan ID
function getUserById($conn, $id) {
    $id = mysqli_real_escape_string($conn, $id);
    $query = "SELECT * FROM users WHERE id_user = '$id'";
    $result = mysqli_query($conn, $query);
    if (!$result) {
        error_log("Error in getUserById: " . mysqli_error($conn));
    }
    return mysqli_fetch_assoc($result);
}

// Fungsi untuk menambah user baru
function addUser($conn, $username, $password, $role, $nama_lengkap, $email = null, $no_telp = null) {
    $username = mysqli_real_escape_string($conn, $username);
    $password = hashPassword($password);
    $role = mysqli_real_escape_string($conn, $role);
    $nama_lengkap = mysqli_real_escape_string($conn, $nama_lengkap);
    $email = $email ? mysqli_real_escape_string($conn, $email) : null;
    $no_telp = $no_telp ? mysqli_real_escape_string($conn, $no_telp) : null;

    $query = "INSERT INTO users (username, password_hash, role, nama_lengkap, email, no_telp) 
              VALUES ('$username', '$password', '$role', '$nama_lengkap', " . 
              ($email ? "'$email'" : "NULL") . ", " . 
              ($no_telp ? "'$no_telp'" : "NULL") . ")";
    
    $result = mysqli_query($conn, $query);
    if (!$result) {
        error_log("Error in addUser: " . mysqli_error($conn));
    }
    return $result;
}

// Fungsi untuk update user
function updateUser($conn, $id, $username, $role, $nama_lengkap, $email = null, $no_telp = null) {
    $id = mysqli_real_escape_string($conn, $id);
    $username = mysqli_real_escape_string($conn, $username);
    $role = mysqli_real_escape_string($conn, $role);
    $nama_lengkap = mysqli_real_escape_string($conn, $nama_lengkap);
    $email = $email ? mysqli_real_escape_string($conn, $email) : null;
    $no_telp = $no_telp ? mysqli_real_escape_string($conn, $no_telp) : null;

    $query = "UPDATE users SET 
              username = '$username',
              role = '$role',
              nama_lengkap = '$nama_lengkap',
              email = " . ($email ? "'$email'" : "NULL") . ",
              no_telp = " . ($no_telp ? "'$no_telp'" : "NULL") . "
              WHERE id_user = '$id'";
    
    $result = mysqli_query($conn, $query);
    if (!$result) {
        error_log("Error in updateUser: " . mysqli_error($conn));
    }
    return $result;
}

// Fungsi untuk update password
function updatePassword($conn, $id, $new_password) {
    $id = mysqli_real_escape_string($conn, $id);
    $password = hashPassword($new_password);
    
    $query = "UPDATE users SET password_hash = '$password' WHERE id_user = '$id'";
    $result = mysqli_query($conn, $query);
    if (!$result) {
        error_log("Error in updatePassword: " . mysqli_error($conn));
    }
    return $result;
}

// Fungsi untuk hapus user
function deleteUser($conn, $id) {
    $id = mysqli_real_escape_string($conn, $id);
    $query = "DELETE FROM users WHERE id_user = '$id'";
    $result = mysqli_query($conn, $query);
    if (!$result) {
        error_log("Error in deleteUser: " . mysqli_error($conn));
    }
    return $result;
}

// Fungsi untuk cek apakah username sudah ada
function isUsernameExists($conn, $username, $exclude_id = null) {
    $username = mysqli_real_escape_string($conn, $username);
    $query = "SELECT id_user FROM users WHERE username = '$username'";
    if ($exclude_id) {
        $exclude_id = mysqli_real_escape_string($conn, $exclude_id);
        $query .= " AND id_user != '$exclude_id'";
    }
    $result = mysqli_query($conn, $query);
    if (!$result) {
        error_log("Error in isUsernameExists: " . mysqli_error($conn));
    }
    return mysqli_num_rows($result) > 0;
}
?> 