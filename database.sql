-- Database Stok Barang: data dipisah per akun
-- Tiap akun hanya melihat dan mengubah kategori, barang, dan transaksinya sendiri.
CREATE DATABASE IF NOT EXISTS db_stok;

USE db_stok;

-- Akun pengguna
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL -- hasil password_hash(), bukan teks asli
);

-- Kategori milik satu akun. Nama boleh sama antar akun, tapi unik di dalam satu akun.
CREATE TABLE IF NOT EXISTS kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    nama_kategori VARCHAR(100) NOT NULL,
    UNIQUE KEY uq_user_kategori (id_user, nama_kategori),
    FOREIGN KEY (id_user) REFERENCES users (id) ON DELETE CASCADE
);

-- Barang milik satu akun, terhubung ke kategori
-- ON DELETE CASCADE pada id_kategori: PHP sudah menolak penghapusan kategori yang masih dipakai,
-- aturan ini hanya memastikan penghapusan akun tidak tersangkut urutan penghapusan.
CREATE TABLE IF NOT EXISTS barang (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    nama_barang VARCHAR(100) NOT NULL,
    id_kategori INT NOT NULL,
    stok INT NOT NULL DEFAULT 0,
    harga INT NOT NULL DEFAULT 0,
    gambar VARCHAR(255) NULL,
    FOREIGN KEY (id_user) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (id_kategori) REFERENCES kategori (id) ON DELETE CASCADE
);

-- Riwayat stok masuk dan keluar. Pemiliknya mengikuti barang.
CREATE TABLE IF NOT EXISTS transaksi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_barang INT NOT NULL,
    jenis ENUM('masuk', 'keluar') NOT NULL,
    jumlah INT NOT NULL,
    tanggal DATE NOT NULL,
    keterangan VARCHAR(255) NULL,
    FOREIGN KEY (id_barang) REFERENCES barang (id) ON DELETE CASCADE
);

-- Tidak ada data awal. Lima kategori awal dibuat otomatis saat akun baru mendaftar (register.php).