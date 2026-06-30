-- Tambah kolom role ke tabel users
ALTER TABLE users ADD COLUMN role ENUM('admin', 'staff') NOT NULL DEFAULT 'staff';

-- Update user admin yang sudah ada
UPDATE users SET role = 'admin' WHERE username = 'admin'; 