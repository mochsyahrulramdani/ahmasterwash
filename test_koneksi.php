<?php

declare(strict_types=1);

ini_set('display_errors', '0');

header('Content-Type: text/plain; charset=utf-8');

try {

    // Memanggil kelas Database
    require_once __DIR__ . '/config/Database.php';

    // Membuat objek Database
    $database = new Database();

    // Mengambil koneksi PDO
    $db = $database->getKoneksi();

    // Memeriksa nama database
    $nama = $db->query(
        'SELECT DATABASE()'
    )->fetchColumn();

    if ($nama !== 'ah_master_wash') {
        throw new RuntimeException(
            'Periksa dbname pada konfigurasi.'
        );
    }

    echo "Koneksi berhasil ke ah_master_wash.\n";

    // Daftar tabel yang harus tersedia
    $wajib = [
        'kasir',
        'pelanggan',
        'menu',
        'pesanan',
        'detail_pesanan',
        'transaksi'
    ];

    // Mengambil seluruh nama tabel
    $ada = $db->query(
        'SHOW TABLES'
    )->fetchAll(PDO::FETCH_COLUMN);

    // Memeriksa tabel yang belum tersedia
    $kurang = array_diff($wajib, $ada);

    if ($kurang) {

        echo 'Tabel belum ditemukan: '
            . implode(', ', $kurang);

    } else {

        echo 'Semua 6 tabel ditemukan.';
    }

} catch (PDOException $e) {

    http_response_code(500);

    $kode = (int) ($e->errorInfo[1] ?? 0);

    echo match ($kode) {

        1045 => 'Periksa username dan password MariaDB.',

        1049 => 'Database belum ditemukan. Periksa impor schema.sql.',

        1044 => 'Akun tidak memiliki akses ke database.',

        2002, 2003 => 'Periksa MySQL di XAMPP, host dan port.',

        default => 'Operasi database gagal. Kode: ' . $kode
    };

} catch (RuntimeException $e) {

    http_response_code(500);

    echo $e->getMessage();

} catch (Throwable $e) {

    http_response_code(500);

    echo 'Periksa nama file, lokasi dan sintaks PHP.';
}