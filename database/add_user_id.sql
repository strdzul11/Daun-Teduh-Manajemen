-- Tambah kolom user_id ke tabel transaksi
ALTER TABLE transaksi ADD COLUMN user_id INT;

-- Tambah foreign key constraint
ALTER TABLE transaksi ADD CONSTRAINT fk_transaksi_user 
FOREIGN KEY (user_id) REFERENCES users(id);

-- Update data yang sudah ada (opsional)
UPDATE transaksi SET user_id = 1 WHERE user_id IS NULL; 