<?php

declare(strict_types=1);


// 1. PENGATURAN AWAL PROGRAM

// Menonaktifkan tampilan detail kesalahan PHP
ini_set('display_errors', '0');

// Menentukan jumlah pengujian yang harus dijalankan
const TARGET_UJI = 22;


// 2. FUNGSI PENGAMAN KELUARAN HTML

function h(string $teks): string
{
    return htmlspecialchars(
        $teks,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}


// 3. INISIALISASI VARIABEL

// Memeriksa apakah program dijalankan melalui terminal
$cli = PHP_SAPI === 'cli';

// Mengambil metode permintaan HTTP
$metode = $_SERVER['REQUEST_METHOD'] ?? '';

// Menyimpan hasil pengujian
$hasil = [];

// Menyimpan pesan kesalahan
$error = '';

// Menyimpan token keamanan
$token = '';

// Menyimpan tahapan program
$tahap = 'Persiapan sesi';

// Menandai proses pengujian
$ujiAktif = false;


// 4. PENGELOLAAN SESSION DAN KEAMANAN

try {

    // Dijalankan apabila program dibuka melalui browser
    if (!$cli) {

        // Menentukan jenis konten halaman
        header('Content-Type: text/html; charset=UTF-8');

        // Hanya mengizinkan GET dan POST
        if (!in_array($metode, ['GET', 'POST'], true)) {

            header('Allow: GET, POST');

            http_response_code(405);

            exit('Metode tidak diizinkan.');
        }

        // Memulai session apabila belum aktif
        if (
            session_status() !== PHP_SESSION_ACTIVE
            && !session_start()
        ) {
            throw new RuntimeException(
                'Sesi gagal dimulai.'
            );
        }

        // Mencegah penyimpanan cache halaman pengujian
        header('Cache-Control: no-store');

        // Mengambil token yang tersimpan pada session
        $tersimpan = $_SESSION['csrf_demo_crud'] ?? null;

        // Mengambil token dari formulir
        $dikirim = $_POST['token'] ?? null;

        
        // 5. VALIDASI TOKEN CSRF

        if (
            $metode === 'POST' &&
            (
                !is_string($tersimpan)
                || $tersimpan === ''
                || !is_string($dikirim)
                || !hash_equals(
                    $tersimpan,
                    $dikirim
                )
            )
        ) {
            http_response_code(403);

            exit(
                'Token tidak valid. Buka kembali halaman demo melalui alamat awal.'
            );
        }

        // Membuat atau memperbarui token keamanan
        if (
            $metode === 'POST'
            || !is_string($tersimpan)
            || $tersimpan === ''
        ) {
            $_SESSION['csrf_demo_crud'] =
                bin2hex(random_bytes(32));
        }

        // Mengambil token terbaru
        $token = $_SESSION['csrf_demo_crud'];

        // Menyimpan perubahan session
        session_write_close();
    }

    
    // 6. MENJALANKAN PENGUJIAN CRUD

    // Pengujian hanya dijalankan melalui CLI atau POST
    if ($cli || $metode === 'POST') {

        // Memanggil file pendukung
        $tahap = 'Pemuatan file proyek';

        require_once __DIR__ . '/bootstrap.php';

        require_once __DIR__ . '/uji.php';

        // Membuat koneksi database
        $tahap = 'Koneksi database';

        $database = new Database();

        $db = $database->getKoneksi();

        // Menjalankan seluruh skenario pengujian
        $ujiAktif = true;

        jalankan($db, $hasil);

        $ujiAktif = false;

        // Memastikan jumlah pengujian sesuai
        if (count($hasil) !== TARGET_UJI) {

            $tahap = 'Pemeriksaan jumlah hasil';

            throw new RuntimeException(
                'Jumlah hasil tidak sesuai.'
            );
        }
    }


// 7. PENANGANAN KESALAHAN

} catch (Throwable $e) {

    // Menentukan posisi pengujian yang terhenti
    if ($ujiAktif) {

        $tahap = 'Pengujian setelah '
            . count($hasil)
            . ' uji lulus';
    }

    // Pesan kesalahan untuk pengguna
    $error = $tahap
        . ' terhenti. Periksa log PHP.';

    // Menyimpan informasi teknis ke log PHP
    error_log(
        sprintf(
            '[Demo CRUD] %s | %s (%s) | %s baris %d',
            $tahap,
            get_class($e),
            $e->getCode(),
            basename($e->getFile()),
            $e->getLine()
        )
    );

    // Mengirim kode kesalahan HTTP
    if (!$cli) {
        http_response_code(500);
    }
}


// 8. MENAMPILKAN HASIL MELALUI TERMINAL

if ($cli) {

    foreach ($hasil as $i => [$aksi, $bukti]) {

        printf(
            "%02d PASS | %s | %s\n",
            $i + 1,
            $aksi,
            $bukti
        );
    }

    // Apabila terdapat kesalahan
    if ($error !== '') {

        fwrite(
            STDERR,
            $error . PHP_EOL
        );

        exit(1);
    }

    // Menampilkan jumlah pengujian berhasil
    echo count($hasil)
        . ' uji lulus'
        . PHP_EOL;

    exit(0);
}

?>

<!DOCTYPE html>

<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>
        Demo CRUD | Ah Master Wash Cafe
    </title>

    <style>

        /*  9. PENGATURAN TAMPILAN HALAMAN */

        body {
            max-width: 950px;
            margin: 32px auto;
            padding: 0 16px;
            background: #f5f3ed;
            color: #213e38;
            font-family: Arial, sans-serif;
            font-size: 16px;
            line-height: 1.5;
        }

        /* Bagian kepala halaman */

        header {
            background: #153f36;
            color: white;
            padding: 24px;
            border-radius: 14px;
        }

        /* Identitas kelompok */

        small {
            color: #efce91;
            letter-spacing: 1px;
        }

        /* Judul utama */

        h1 {
            font-size: clamp(22px, 4vw, 30px);
            margin: 8px 0;
        }

        /* Judul hasil pengujian */

        h2 {
            font-size: 21px;
        }

        /*  10. TAMPILAN TOMBOL */

        button {
            background: #efce91;
            color: #213e38;
            padding: 12px 18px;
            border: none;
            border-radius: 7px;
            font-family: Arial, sans-serif;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #e5bb70;
        }

        /* 11. TAMPILAN TABEL HASIL PENGUJIAN */

        .tabel {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th,
        td {
            text-align: left;
            padding: 9px;
            border-bottom: 1px solid #d1ded8;
        }

        th {
            background: #e2ede6;
        }

        /* Warna status pengujian berhasil */

        b {
            color: #056044;
        }

        /* Warna pesan kesalahan */

        [role="alert"] {
            color: #932d19;
            font-weight: bold;
        }

        /* 12. PENGATURAN CETAK HASIL PENGUJIAN */

        @media print {

            @page {
                size: A4;
                margin: 12mm;
            }

            body,
            header,
            small {
                background: white;
                color: black;
                margin: 0;
                padding: 0;
            }

            body {
                font-size: 10pt;
                line-height: 1.25;
            }

            form,
            header p {
                display: none;
            }

            .tabel {
                overflow: visible;
            }

            th,
            td {
                padding: 4px;
            }

            tr {
                break-inside: avoid;
            }

            h1,
            h2 {
                font-size: 14pt;
            }
        }

    </style>

</head>

<body>

    
         <!-- 13. HEADER APLIKASI -->

    <header>

        <small>
            AH MASTER WASH CAFE | KELOMPOK 7
        </small>

        <h1>
            Pengujian CRUD Menu dan Transaksi
        </h1>

        <p>
            Pengujian memakai data fiktif dan
            menjalankan rollback.
            Nomor otomatis dapat bertambah.
        </p>

        <!-- Formulir untuk menjalankan pengujian -->

        <?php if ($token !== ''): ?>

            <form method="post">

                <input
                    type="hidden"
                    name="token"
                    value="<?= h($token) ?>"
                >

                <button type="submit">
                    Jalankan Uji CRUD
                </button>

            </form>

        <?php endif; ?>

    </header>

    
         <!-- 14. MENAMPILKAN PESAN KESALAHAN -->

    <?php if ($error !== ''): ?>

        <p role="alert">
            <?= h($error) ?>
        </p>

    <?php endif; ?>

    
         <!-- 15. MENAMPILKAN HASIL PENGUJIAN  -->

    <?php if ($hasil): ?>

        <h2>

            <?= $error === ''
                ? 'Selesai'
                : 'Hasil sementara' ?>

            — <?= count($hasil) ?>

            dari <?= TARGET_UJI ?> uji lulus

        </h2>

        <div class="tabel">

            <table>

                <thead>

                    <tr>
                        <th>No.</th>
                        <th>Skenario</th>
                        <th>Hasil aktual</th>
                        <th>Status</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach (
                        $hasil as $i => [$aksi, $bukti]
                    ): ?>

                        <tr>

                            <td>
                                <?= $i + 1 ?>
                            </td>

                            <td>
                                <?= h($aksi) ?>
                            </td>

                            <td>
                                <?= h($bukti) ?>
                            </td>

                            <td>
                                <b>PASS</b>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</body>

</html>