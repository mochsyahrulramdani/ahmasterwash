<?php

declare(strict_types=1);

// Memanggil kelas Database
require_once __DIR__ . '/config/Database.php';

// Mendaftarkan pemanggilan kelas secara otomatis
spl_autoload_register(
    static function (string $nama): void
    {
        // Memvalidasi format nama kelas
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $nama)) {
            return;
        }

        // Menentukan lokasi file kelas
        $file = __DIR__ . '/classes/' . $nama . '.php';

        // Memastikan file tersedia dan dapat dibaca
        if (is_file($file) && is_readable($file)) {
            require_once $file;
        }
    }
);