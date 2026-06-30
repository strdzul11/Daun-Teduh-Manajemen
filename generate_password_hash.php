<?php
// Password yang akan di-hash
$passwords = [
    'admin123' => 'admin',
    'staff123' => 'staff1',
    'staff123' => 'staff2'
];

echo "Generated password hashes:\n\n";

foreach ($passwords as $password => $username) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    echo "Username: $username\n";
    echo "Password: $password\n";
    echo "Hash: $hash\n\n";
}

// Verifikasi hash
echo "\nVerifying hashes:\n\n";
foreach ($passwords as $password => $username) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $verify = password_verify($password, $hash);
    echo "Username: $username\n";
    echo "Password: $password\n";
    echo "Verification result: " . ($verify ? "SUCCESS" : "FAILED") . "\n\n";
}
?> 