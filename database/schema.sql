CREATE DATABASES IF NOT EXISTS ah_master_wash
CHARACTER SET utf8mb4
COLLATE utf8mb_unicode_ci;

USE ah_master_wash;

-- 1. Tabel Kasir --

CREATE TABLE IF NOT EXISTS kasir(
    id_kasir INT AUTO_INCREMENT PRIMARY KEY,
    nama_kasir VARCHAR(80) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

-- 2. Tabel Pelanggan --

CREATE TABLE IF NOT EXISTS pelanggan (
    id_pelanggan INT AUTO_INCREMENT PRIMARY KEY,
    nama_pelanggan VARCHAR(80) NOT NULL
) ENGINE=InnoDB;

-- 3. Tabel Layanan --

CREATE TABLE IF NOT EXISTS menu(
    id_menu INT AUTO_INCREMENTA
)