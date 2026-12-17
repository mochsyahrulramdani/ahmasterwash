<?php

declare(strict_types=1);

final class Database
{
    // Atribut private untuk menyimpan koneksi PDO
    private PDO $koneksi;

    // Constructor
    public function __construct(?array $config = null)
    {
        // Memeriksa ekstensi PDO MySQL
        if (!extension_loaded('pdo_mysql')) {
            throw new RuntimeException(
                'Ekstensi pdo_mysql belum aktif.'
            );
        }

        // Mengambil file konfigurasi
        if ($config === null) {

            $file = __DIR__ . '/config.local.php';

            // Menggunakan konfigurasi contoh
            // apabila konfigurasi lokal tidak tersedia
            if (!is_file($file)) {
                $file = __DIR__ . '/config.example.php';
            }

            // Memeriksa keberadaan file konfigurasi
            if (!is_file($file) || !is_readable($file)) {
                throw new RuntimeException(
                    'File konfigurasi tidak ditemukan atau tidak bisa dibaca.'
                );
            }

            // Memanggil isi file konfigurasi
            $config = require $file;
        }

        // Memastikan konfigurasi berbentuk array
        if (!is_array($config)) {
            throw new RuntimeException(
                'Konfigurasi harus mengembalikan array.'
            );
        }

        // Memeriksa kelengkapan konfigurasi
        foreach (['dsn', 'user', 'password'] as $key) {

            if (
                !isset($config[$key]) ||
                !is_string($config[$key])
            ) {
                throw new RuntimeException(
                    "Periksa konfigurasi $key."
                );
            }
        }

        // Memeriksa DSN dan username
        if (
            !str_starts_with($config['dsn'], 'mysql:') ||
            trim($config['user']) === ''
        ) {
            throw new RuntimeException(
                'Periksa DSN MySQL dan nama pengguna.'
            );
        }

        // Membuat koneksi menggunakan PDO
        $this->koneksi = new PDO(
            $config['dsn'],
            $config['user'],
            $config['password'],
            [
                PDO::ATTR_ERRMODE =>
                    PDO::ERRMODE_EXCEPTION,

                PDO::ATTR_DEFAULT_FETCH_MODE =>
                    PDO::FETCH_ASSOC,

                PDO::ATTR_EMULATE_PREPARES =>
                    false
            ]
        );
    }

    // Getter untuk mengambil koneksi
    public function getKoneksi(): PDO
    {
        return $this->koneksi;
    }

    // Destructor
    public function __destruct()
    {
        if (getenv('CAFE_LOG') === '1') {
            error_log('Siklus objek Database selesai.');
        }
    }
}