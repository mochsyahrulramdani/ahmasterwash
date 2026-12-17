<?php

declare(strict_types=1);

header('Content-Type: text/plain; charset=utf-8');

try {
    // Memanggil bootstrap
    require_once __DIR__ . '/bootstrap.php';

    // Memeriksa pemanggilan otomatis kelas Menu
    if (!class_exists(Menu::class)) {
        exit('Menu belum dimuat. Periksa classes/Menu.php dan nama kelasnya.');
    }

    echo "Kelas Menu berhasil dimuat.\n";

    // Membuat koneksi database
    $database = new Database();

    $db = $database->getKoneksi();

    echo "Koneksi database berhasil.\n";

    // Membuat objek Menu
    $menu = new Menu(
        $db,
        'Americano',
        'Kopi',
        18000
    );

    // Menampilkan informasi menu
    echo $menu->getNama()
        . ' - Rp'
        . number_format($menu->getHarga(), 0, ',', '.');

} catch (PDOException $e) {
    echo 'Koneksi gagal. Periksa MySQL dan konfigurasi database.';

} catch (Throwable $e) {
    echo 'Pengujian gagal. Periksa log PHP atau Apache.';

    error_log(
        get_class($e)
        . ' di '
        . $e->getFile()
        . ' baris '
        . $e->getLine()
    );
}