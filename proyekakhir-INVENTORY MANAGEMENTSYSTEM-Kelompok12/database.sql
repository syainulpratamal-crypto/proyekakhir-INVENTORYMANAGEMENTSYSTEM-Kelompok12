-- Database: inventori
CREATE DATABASE IF NOT EXISTS inventori CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE inventori;

-- Tabel users
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','staff') NOT NULL DEFAULT 'staff',
    is_main_admin TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel kategori
CREATE TABLE kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel barang
CREATE TABLE barang (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_barang VARCHAR(20) NOT NULL UNIQUE,
    nama_barang VARCHAR(150) NOT NULL,
    id_kategori INT,
    stok INT NOT NULL DEFAULT 0,
    stok_minimum INT NOT NULL DEFAULT 5,
    satuan VARCHAR(20) NOT NULL DEFAULT 'pcs',
    harga INT NOT NULL DEFAULT 0,
    deskripsi TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_kategori) REFERENCES kategori(id) ON DELETE SET NULL
);

-- Tabel stok masuk
CREATE TABLE stok_masuk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_barang INT NOT NULL,
    jumlah INT NOT NULL,
    tanggal DATE NOT NULL,
    keterangan TEXT,
    id_user INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_barang) REFERENCES barang(id) ON DELETE CASCADE,
    FOREIGN KEY (id_user) REFERENCES users(id)
);

-- Tabel stok keluar
CREATE TABLE stok_keluar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_barang INT NOT NULL,
    jumlah INT NOT NULL,
    tanggal DATE NOT NULL,
    keterangan TEXT,
    id_user INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_barang) REFERENCES barang(id) ON DELETE CASCADE,
    FOREIGN KEY (id_user) REFERENCES users(id)
);

-- Data awal: admin utama (is_main_admin = 1, tidak bisa dihapus)
INSERT INTO users (username, email, password, role, is_main_admin) VALUES
('admin', 'admin@inventori.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1),
('staff1', 'staff@inventori.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff', 0);
-- Password default: password

-- Data kategori awal
INSERT INTO kategori (nama_kategori, deskripsi) VALUES
('Elektronik', 'Barang-barang elektronik'),
('Alat Tulis', 'Perlengkapan kantor dan alat tulis'),
('Furniture', 'Perabotan dan furnitur kantor');

-- Data barang awal
INSERT INTO barang (kode_barang, nama_barang, id_kategori, stok, stok_minimum, satuan, harga) VALUES
('BRG-001', 'Laptop Asus', 1, 10, 3, 'unit', 8500000),
('BRG-002', 'Mouse Wireless', 1, 25, 5, 'pcs', 150000),
('BRG-003', 'Pulpen Pilot', 2, 100, 20, 'pcs', 5000),
('BRG-004', 'Buku Tulis', 2, 50, 10, 'pcs', 8000),
('BRG-005', 'Kursi Kantor', 3, 8, 2, 'unit', 750000);
