-- Buat tabel users jika belum ada
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staff') NOT NULL DEFAULT 'staff',
    nama_lengkap VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    no_telp VARCHAR(15),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tambah user admin default jika belum ada
INSERT INTO users (username, password, role, nama_lengkap, email)
SELECT 'admin', 'admin123', 'admin', 'Administrator', 'admin@kafe.com'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'admin');

-- Tambah beberapa user staff default
INSERT INTO users (username, password, role, nama_lengkap, email)
SELECT 'staff1', 'staff123', 'staff', 'Staff Satu', 'staff1@kafe.com'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'staff1');

INSERT INTO users (username, password, role, nama_lengkap, email)
SELECT 'staff2', 'staff123', 'staff', 'Staff Dua', 'staff2@kafe.com'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'staff2'); 