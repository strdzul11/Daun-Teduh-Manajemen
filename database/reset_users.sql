-- Hapus tabel users jika sudah ada
DROP TABLE IF EXISTS users;

-- Buat tabel users baru
CREATE TABLE users (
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

-- Insert user admin dengan password 'admin123'
INSERT INTO users (username, password, role, nama_lengkap, email) VALUES 
('admin', '$2y$10$0roB9SM0q22rWI6HQvUyme/gbB8bkOiJ.MWh2ccnWdvASCMDQI7xm', 'admin', 'Administrator', 'admin@kafe.com');

-- Insert user staff dengan password 'staff123'
INSERT INTO users (username, password, role, nama_lengkap, email) VALUES 
('staff1', '$2y$10$0roB9SM0q22rWI6HQvUyme/gbB8bkOiJ.MWh2ccnWdvASCMDQI7xm', 'staff', 'Staff Satu', 'staff1@kafe.com'),
('staff2', '$2y$10$0roB9SM0q22rWI6HQvUyme/gbB8bkOiJ.MWh2ccnWdvASCMDQI7xm', 'staff', 'Staff Dua', 'staff2@kafe.com'); 