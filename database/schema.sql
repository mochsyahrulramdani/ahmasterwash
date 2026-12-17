CREATE DATABASE IF NOT EXISTS ah_master_wash
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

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

-- 3. Tabel Menu --

CREATE TABLE IF NOT EXISTS menu(
    id_menu INT AUTO_INCREMENT PRIMARY KEY,
    nama_menu VARCHAR(80) NOT NULL,
    kategori ENUM(
        'Kopi',
        'Non Kopi',
        'Makanan'
    ) NOT NULL

    harga INT NOT NULL, 
        CHECK (harga BETWEEN 1 AND 1000000),

    status ENUM(
        'Tersedia',
        'Tidak Tersedia'
    ) NOT NULL DEFAULT 'Tersedia',

    CHECK (CHAR_LEGTH(TRIM(nama_menu)) > 0)
) ENGINE=InnoDB;

-- 4. Tabel Pesanan --

CREATE TABLE IF NOT EXISTS pesanan(
    id_pesanan INT AUTO_INCREMENT PRIMARY KEY,
    id_pelanggan INT NOT NULL,
    nomor_meja INT NOT NULL,
        CHECK (nomor_meja BETWEEN 1 AND 99),
    
    tanggan_pesanan DATETIME NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    total_harga BIGINT NOT NULL
        CHECK (total_harga > 0),

    status_pesanan ENUM(
        'Menunggu pembayaran',
        'Diperoses',
        'Selesai'
    ) NOT NULL DEFAULT 'Menunggu pembayaran',

    FOREIGN KEY (id_pelanggan) 
        REFERENCES pelanggan(id_pelanggan)
        ON DELEETE RESTRICT

) ENGINE=InnoDB;

-- 5. Tabel Detail Pesanan --

CREATE TABLE IF NOT EXISTS detail_pesanan(
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    id_pesanan INT NOT NULL,
    id_menu INT NOT NULL,
    jumlah INT NOT NULL,
        CHECK (jumlah BETWEEN 1 AND 99),
    
    harga_satuan INT NOT NULL
        CHECK (hraga_satuan > 0),
    
    subtotal BIGINT NOT NULL,

    CHECK (subtital = jumlah * harga_satuan),

    UNIQUE (id_pesanan, id_menu),

    FOREIGN KEY (id_pesanan)
        REFERENCES pesanan(id_pesanan)
        ON DELETE RESTRICT,

    FOREIGN KEY (id_menu)
        REFERENCES menu(id_menu)
        ON DELETE RESTRICT

) ENGINE=InnoDB;

-- 6. Tabel Transaksi --

CREATE TABLE IF NOT EXISTS transaksi (
    id_transaksi INT AUTO_INCREMENT PRIMARY KEY,
    id_pesanan INT NOT NULL UNIQUE,
    id_kasir INT NOT NULL,

    tanggal_transaksi DATETIME NOT NULL 
        DEFAULT CURRENT_TIMESTAMP,

    total_bayar BIGINT NOT NULL
        CHECK (total_bayar > 0),

    uang_diterima BIGINT NOT NULL,

    kembalian BIGINT NOT NULL,

    CHECK (
        uang_diterima >= total_bayar
        AND kembalian = uang_diterima - total_bayar
    )

    FOREIGN KEY (id_kasir)
        REFERENCE kasri(id_kasir)
        ON DELETE RESTRICT
        
) ENGINE=InnoDB;