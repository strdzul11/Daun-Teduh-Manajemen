# 🍃 Kafe Daun Teduh - Sistem Inventori & POS Kasir

Sistem Manajemen Inventori dan Kasir POS (Point of Sale) modern yang dirancang khusus untuk operasional **Kafe Daun Teduh**. Sistem ini dibuat menggunakan PHP Native procedural dan terintegrasi penuh dengan database MySQL untuk mengelola stok bahan baku secara otomatis berdasarkan resep menu, mengelola hubungan pelanggan (CRM), menyajikan analitik penjualan, serta mendukung pelaporan keuangan.

---

## 🚀 Fitur Utama

### 1. 📊 Dashboard & Analitik Penjualan
*   **Pendapatan Bersih**: Menampilkan total pendapatan bersih riil (setelah diskon) untuk harian dan bulanan.
*   **Grafik Penjualan**: Visualisasi tren penjualan mingguan/bulanan.
*   **Statistik Kategori & Metode**: Ringkasan metode pembayaran terpopuler (Cash, QRIS, Transfer, Debit, Kredit) dan produk paling laris.
*   **Monitoring Bahan Baku**: Status cepat bahan baku yang stoknya di bawah batas aman.

### 2. 🛒 Kasir POS Modern (Point of Sale)
*   **Desain Kolom Terbagi**: Tata letak dua kolom untuk memudahkan navigasi produk dan keranjang belanja secara bersamaan.
*   **Mutasi AJAX Asinkron**: Tambah menu, ubah kuantitas (stepper `+`/`-`), hapus, dan reset keranjang berjalan instan tanpa reload halaman penuh.
*   **Pencarian & Filter Instan**: Pencarian menu real-time client-side dan tab filter per-kategori (Semua, Kopi, Teh, Minuman, Makanan, Snack).
*   **Visualisasi Porsi Makanan**: Membedakan menu minuman (yang memiliki opsi Hot/Ice) dengan menu makanan/snack yang ditampilkan sebagai tombol beli biasa.
*   **Nominal Cepat**: Tombol nominal uang kembalian cepat yang terhitung otomatis berdasarkan Grand Total (misal: "Uang Pas", Rp50.000, Rp100.000, dst.).
*   **Validasi Stok Real-time**: Sistem mendeteksi sisa stok bahan baku berdasarkan resep menu sebelum dimasukkan ke keranjang belanja. Kartu menu otomatis menampilkan badge **"Stok Terbatas"** atau **"Habis"** (tombol dinonaktifkan).

### 3. 📦 Manajemen Inventori & Resep Otomatis
*   **Database Trigger**: Trigger MySQL `trg_kurangi_stok` otomatis memotong stok bahan baku (`bahan`) sesuai takaran resep setiap kali detail transaksi dicatat.
*   **Log Pergerakan Stok**: Transparansi mutasi masuk/keluar stok bahan baku yang terdokumentasi rapi di tabel `stok_log`.

### 4. 👥 Modul CRM & Segmentasi Pelanggan (RFM)
*   **Loyalty Points**: Member pelanggan mengumpulkan poin secara otomatis (1 poin setiap transaksi kelipatan Rp10.000).
*   **Segmentasi RFM (Recency, Frequency, Monetary)**: Mengelompokkan pelanggan secara otomatis ke dalam kategori **VIP**, **Loyal**, **Regular**, dan **Tidak Aktif** berdasarkan kebiasaan belanja.
*   **Afinitas Produk**: Analisis menu terfavorit yang paling sering dibeli oleh pelanggan tertentu.

### 5. 🖨️ Laporan Keuangan & Ekspor Excel (CSV)
*   **Laporan Terpaginasi**: Laporan transaksi bulanan cepat dengan pagination 15 baris per halaman.
*   **Tiga Jenis Laporan**: Laporan Transaksi utama, Laporan Penjualan Detail, dan Laporan Akumulasi Penjualan per Produk.
*   **Ekspor Microsoft Excel**: Tombol ekspor instan ke format CSV dengan format pemisah semicolon (`;`) dan penanda UTF-8 BOM agar rapi saat dibuka di Microsoft Excel.
*   **Cetak Struk Fisik**: Konfigurasi cetak struk termal mini yang rapi langsung ke printer thermal.

### 6. 🔐 Hak Akses Multi-User (RBAC)
Membatasi akses menu secara ketat sesuai dengan tugas operasional:
*   **Admin**: Akses penuh ke seluruh fitur sistem, manajemen pengguna, dan pengaturan sistem.
*   **Manajer**: Akses Dashboard, Laporan Keuangan, CRM pelanggan, dan memonitor daftar produk/stok (read-only). Tidak dapat menginput transaksi atau mengubah pengaturan.
*   **Kasir**: Hanya dapat mengakses POS Transaksi, melihat daftar produk, dan ketersediaan stok.

### 7. ⚙️ Pengaturan Kafe Dinamis
*   Form CRUD konfigurasi detail kafe (Nama Kafe, Alamat, No. Telepon, dan Footer Pesan Struk). Data ini langsung terintegrasi dengan bagian header/footer di struk belanja tercetak.

---

## 🛠️ Stack Teknologi
*   **Backend**: PHP Native (Procedural, `mysqli`)
*   **Database**: MySQL/MariaDB
*   **Frontend**: Bootstrap 5, Bootstrap Icons, Vanilla JS (AJAX Fetch API)
*   **Aesthetics**: Navy Theme (`rgb(13,13,97)`), Yellow Accents (`rgb(224,224,26)`), Custom Font `eFootball Sans` & `Stencil`.

---

## 📥 Panduan Instalasi

1.  **Clone Repositori**:
    Pindahkan atau clone repositori ini ke folder `htdocs` XAMPP Anda:
    ```bash
    git clone https://github.com/strdzul11/Daun-Teduh-Manajemen.git
    ```
2.  **Impor Database**:
    *   Aktifkan MySQL di control panel XAMPP.
    *   Buka `phpMyAdmin` (`http://localhost/phpmyadmin/`), buat database baru bernama `inventori_kafe`.
    *   Import file SQL rancangan database: `database/setup_database.sql`.
3.  **Konfigurasi Koneksi**:
    *   Sesuaikan konfigurasi database Anda di file `includes/config.php` (kredensial bawaan: localhost, root, password kosong).
4.  **Menjalankan Data Seeder (Sangat Direkomendasikan)**:
    Untuk mengisi data demo yang melimpah dan realistis agar visualisasi grafik analitik dashboard dan segmentasi CRM terisi indah, jalankan perintah CLI berikut di root project:
    *   **Seed Menu & Resep**:
        ```bash
        php database/seed_menu.php
        ```
    *   **Seed Transaksi 120 Hari Terakhir**:
        ```bash
        php database/seed_data.php
        ```
5.  **Akses Aplikasi**:
    Buka web browser dan akses alamat `http://localhost/inventori_kafe/`.

---

## 🔑 Kredensial Login Bawaan

| Role | Username | Password | Hak Akses |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin` | `admin123` | Akses Penuh / All Modules |
| **Manajer** | `manajer1` | `staff123` | Dashboard, Laporan, CRM, Stok |
| **Kasir** | `kasir1` | `staff123` | Transaksi POS, Cek Stok |

---

## 📝 Catatan Tambahan (Roadmap / TODO)
*   [ ] Penerapan diskon spesifik per item menu (saat ini diskon baru di tingkat transaksi).
*   [ ] Fitur penahanan pesanan sementara (*Hold/Park Order*) untuk multi-keranjang.
*   [ ] Integrasi scanner barcode untuk mempercepat identifikasi produk.
