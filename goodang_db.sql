CREATE DATABASE IF NOT EXISTS goodang_db;
USE goodang_db;

CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE,
    password VARCHAR(255),
    nama_depan VARCHAR(50),
    nama_belakang VARCHAR(50),
    email VARCHAR(100) UNIQUE,
    perusahaan VARCHAR(100),
    no_hp VARCHAR(20),
    role ENUM('admin','user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE gudang (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    nama_gudang VARCHAR(100),
    lokasi VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE kategori (
    id INT PRIMARY KEY AUTO_INCREMENT,
    gudang_id INT,
    nama_kategori VARCHAR(50),
    deskripsi TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (gudang_id) REFERENCES gudang(id) ON DELETE CASCADE
);

CREATE TABLE supplier (
    id INT PRIMARY KEY AUTO_INCREMENT,
    gudang_id INT,
    nama_supplier VARCHAR(100),
    kontak VARCHAR(50),
    telepon VARCHAR(20),
    email VARCHAR(100),
    alamat TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (gudang_id) REFERENCES gudang(id) ON DELETE CASCADE
);

CREATE TABLE barang (
    id INT PRIMARY KEY AUTO_INCREMENT,
    gudang_id INT,
    kode_barang VARCHAR(50) UNIQUE,
    nama_barang VARCHAR(100),
    kategori_id INT,
    supplier_id INT,
    stok INT DEFAULT 0,
    satuan VARCHAR(20),
    deskripsi TEXT,
    status ENUM('ada','stok_habis','dihentikan','masuk','keluar') DEFAULT 'ada',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (gudang_id) REFERENCES gudang(id) ON DELETE CASCADE,
    FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE SET NULL,
    FOREIGN KEY (supplier_id) REFERENCES supplier(id) ON DELETE SET NULL
);

CREATE TABLE user_gudang (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    gudang_id INT,
    role ENUM('owner','manager','staff') DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (gudang_id) REFERENCES gudang(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_gudang (user_id, gudang_id)
);

INSERT INTO users (username, password, nama_depan, nama_belakang, email, role) 
VALUES ('admin', MD5('admin123'), 'Administrator', 'Sistem', 'admin@goodang.com', 'admin');

INSERT INTO gudang (user_id, nama_gudang, lokasi) 
VALUES (1, 'Gudang Utama', 'Jl. Merdeka No. 1, Jakarta');

INSERT INTO user_gudang (user_id, gudang_id, role) 
VALUES (1, 1, 'owner');