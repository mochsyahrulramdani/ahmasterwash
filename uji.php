<?php

declare(strict_types=1);


// FUNGSI UNTUK MEMERIKSA HASIL PENGUJIAN

function cek(
    array &$hasil,
    string $uji,
    bool $ok,
    string $bukti
): void {
    if (!$ok) {
        throw new RuntimeException(
            'Pemeriksaan gagal pada ' . $uji
        );
    }

    $hasil[] = [$uji, $bukti];
}


// FUNGSI UNTUK MENGUJI PENOLAKAN INPUT TIDAK VALID

function ditolak(
    callable $aksi,
    string $jenis,
    ?int $kode = null
): bool {
    try {
        $aksi();

    } catch (Throwable $e) {

        // Memastikan jenis exception sesuai
        if (!($e instanceof $jenis)) {
            throw $e;
        }

        // Memastikan kode kesalahan database sesuai
        if (
            $kode !== null &&
            (
                !($e instanceof PDOException)
                || (int) ($e->errorInfo[1] ?? 0) !== $kode
            )
        ) {
            throw $e;
        }

        return true;
    }

    return false;
}


// FUNGSI UTAMA UNTUK MENJALANKAN SELURUH PENGUJIAN

function jalankan(PDO $db, array &$hasil): void
{
    // Membatasi pengujian hanya melalui CLI atau POST
    if (
        PHP_SAPI !== 'cli'
        && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
    ) {
        throw new LogicException(
            'Gunakan CLI atau POST melalui demo_crud.php.'
        );
    }

    // Memastikan tidak ada transaksi lain yang aktif
    if ($db->inTransaction()) {
        throw new LogicException(
            'Gunakan koneksi tanpa transaksi aktif.'
        );
    }

    // Mengosongkan hasil pengujian sebelumnya
    $hasil = [];

    
    // 1. PENGUJIAN KONEKSI DATABASE

    $jumlahTabel = $db->query(
        "SELECT COUNT(*)
         FROM information_schema.tables
         WHERE table_schema = DATABASE()
         AND engine = 'InnoDB'
         AND table_name IN (
             'menu',
             'kasir',
             'pelanggan',
             'pesanan',
             'detail_pesanan',
             'transaksi'
         )"
    )->fetchColumn();

    cek(
        $hasil,
        'Koneksi PDO',

        $db->query('SELECT DATABASE()')
            ->fetchColumn() === 'ah_master_wash'

        && (int) $jumlahTabel === 6

        && (int) $db->getAttribute(
            PDO::ATTR_ERRMODE
        ) === PDO::ERRMODE_EXCEPTION

        && (int) $db->getAttribute(
            PDO::ATTR_DEFAULT_FETCH_MODE
        ) === PDO::FETCH_ASSOC

        && (int) $db->query(
            'SELECT @@foreign_key_checks'
        )->fetchColumn() === 1,

        'PHP ' . PHP_VERSION . ' · ' .
        $db->getAttribute(
            PDO::ATTR_SERVER_VERSION
        )
    );

    // Memulai transaksi database
    $db->beginTransaction();

    try {

        
        // 2. PENGUJIAN TAMBAH MENU (CREATE)

        $m = new Menu(
            $db,
            "Kopi O'Brien",
            'Kopi',
            22000
        );

        $id = $m->tambah();

        cek(
            $hasil,
            'Tambah menu',
            $id > 0,
            'ID ' . $id . ' · ' . $m->getNama()
        );

        
        // 3. PENGUJIAN BACA SELURUH MENU (READ)

        $daftar = $m->semua();

        cek(
            $hasil,
            'Baca daftar',

            in_array(
                $id,
                array_map(
                    'intval',
                    array_column(
                        $daftar,
                        'id_menu'
                    )
                ),
                true
            ),

            'ID baru ditemukan dalam daftar'
        );

        
        // 4. PENGUJIAN PENCARIAN BERDASARKAN ID

        $row = $m->cari($id);

        cek(
            $hasil,
            'Cari ID',

            $row &&
            $row['nama_menu'] === $m->getNama() &&
            (int) $row['harga'] === 22000,

            ($row['nama_menu'] ?? '') .
            ' · Rp' . ($row['harga'] ?? 0)
        );

        
        // 5. PENGUJIAN PENCARIAN NAMA DAN OVERLOADING

        cek(
            $hasil,
            'Cari nama / __call',

            in_array(
                $id,
                array_map(
                    'intval',
                    array_column(
                        $m->cariNama("O'Brien"),
                        'id_menu'
                    )
                ),
                true
            ),

            'Nama dengan tanda petik terbaca utuh'
        );

        
        // 6. PENGUJIAN UBAH HARGA MENU (UPDATE)

        $m->setHarga(20000);

        cek(
            $hasil,
            'Ubah harga',

            $m->ubah($id) &&
            (int) ($m->cari($id)['harga'] ?? 0) === 20000,

            'Rp22.000 menjadi Rp20.000'
        );

        // Menambahkan menu kedua untuk pengujian pesanan

        $teh = new Menu(
            $db,
            'Es Teh Uji',
            'Non-Kopi',
            5000
        );

        $tid = $teh->tambah();

        
        // 7. PENGUJIAN HAPUS MENU (DELETE)

        $hapus = new Menu(
            $db,
            'Menu sementara',
            'Makanan',
            9000
        );

        $hid = $hapus->tambah();

        cek(
            $hasil,
            'Hapus menu',

            $hapus->hapus($hid) &&
            $m->cari($hid) === null,

            'ID ' . $hid .
            ' tidak ditemukan setelah dihapus'
        );

        
        // 8. PENGUJIAN NAMA MENU KOSONG

        cek(
            $hasil,
            'Nama kosong',

            ditolak(
                fn() => $m->setNama(' '),
                InvalidArgumentException::class
            ),

            'Ditolak oleh setter'
        );

        
        // 9. PENGUJIAN HARGA NEGATIF

        cek(
            $hasil,
            'Harga negatif',

            ditolak(
                fn() => $m->setHarga(-5),
                InvalidArgumentException::class
            ) &&
            $m->getHarga() === 20000,

            'Ditolak, harga tetap Rp20.000'
        );

        
        // 10. PENGUJIAN VALIDASI OVERLOADING DINAMIS

        cek(
            $hasil,
            'Argumen dinamis',

            ditolak(
                fn() => $m->cariNama(1, 2),
                InvalidArgumentException::class
            ) &&

            ditolak(
                fn() => $m->acak(),
                BadMethodCallException::class
            ),

            'Jumlah argumen dan nama metode yang salah ditolak'
        );

        
        // MEMBUAT DATA PELANGGAN DAN KASIR FIKTIF

        $pel = (new Pelanggan(
            'Rina Uji'
        ))->simpan($db);

        $kas = (new Kasir(
            'Kasir Uji',
            'uji_' . bin2hex(random_bytes(6))
        ))->simpan(
            $db,
            bin2hex(random_bytes(12))
        );

        // Membuat objek Pesanan
        $p = new Pesanan($db);

        // Membuat objek Meja
        $meja = new Meja(7);

        
        // 11. PENGUJIAN JUMLAH PESANAN NOL

        cek(
            $hasil,
            'Jumlah nol',

            ditolak(
                fn() => $p->simpan(
                    $pel,
                    $meja,
                    [$id => 0]
                ),
                InvalidArgumentException::class
            ),

            'Jumlah 0 ditolak'
        );

        
        // 12. PENGUJIAN MENU TIDAK TERSEDIA

        cek(
            $hasil,
            'Menu tidak ada',

            ditolak(
                fn() => $p->simpan(
                    $pel,
                    $meja,
                    [$hid => 1]
                ),
                DomainException::class
            ),

            'Referensi menu yang sudah dihapus ditolak'
        );

        
        // 13. PENGUJIAN PELANGGAN TIDAK TERSEDIA

        cek(
            $hasil,
            'Pelanggan tidak ada',

            ditolak(
                fn() => $p->simpan(
                    -1,
                    $meja,
                    [$id => 1]
                ),
                PDOException::class,
                1452
            ),

            'FK pelanggan menolak ID -1 (1452)'
        );

        
        // 14. PENGUJIAN MENYIMPAN PESANAN VALID

        $pid = $p->simpan(
            $pel,
            $meja,
            [
                $id => 2,
                $tid => 1
            ]
        );

        // Memeriksa jumlah detail dan total subtotal

        $q = $db->prepare(
            "SELECT COUNT(*), SUM(subtotal)
             FROM detail_pesanan
             WHERE id_pesanan = ?"
        );

        $q->execute([$pid]);

        [$n, $sum] = $q->fetch(PDO::FETCH_NUM);

        // Memeriksa data pesanan utama

        $q = $db->prepare(
            "SELECT id_pelanggan,
                    nomor_meja,
                    total_harga,
                    status_pesanan
             FROM pesanan
             WHERE id_pesanan = ?"
        );

        $q->execute([$pid]);

        $awal = $q->fetch(PDO::FETCH_ASSOC);

        cek(
            $hasil,
            'Pesanan meja 7',

            $awal !== false &&

            (int) $awal['id_pelanggan'] === $pel &&

            (int) $awal['nomor_meja'] === 7 &&

            (int) $awal['total_harga'] === 45000 &&

            $awal['status_pesanan']
                === StatusPesanan::MENUNGGU_PEMBAYARAN->value &&

            $p->getTotal() === 45000 &&

            (int) $n === 2 &&

            (int) $sum === 45000,

            '2 × Rp20.000 + Rp5.000 = Rp45.000'
        );

        
        // 15. PENGUJIAN PERLINDUNGAN RIWAYAT PESANAN

        cek(
            $hasil,
            'Proteksi riwayat',

            ditolak(
                fn() => $m->hapus($id),
                PDOException::class,
                1451
            ),

            'Menu terpakai tidak dapat dihapus (1451)'
        );

        
        // 16. PENGUJIAN HARGA HISTORIS

        $m->setHarga(23000);

        $berubah = $m->ubah($id)
            && (int) ($m->cari($id)['harga'] ?? 0) === 23000;

        $q = $db->prepare(
            "SELECT harga_satuan
             FROM detail_pesanan
             WHERE id_pesanan = ?
             AND id_menu = ?"
        );

        $q->execute([
            $pid,
            $id
        ]);

        cek(
            $hasil,
            'Harga historis',

            $berubah &&
            (int) $q->fetchColumn() === 20000,

            'Harga saat pesan tetap Rp20.000'
        );

    
        // 17. PENGUJIAN PEMBAYARAN KURANG

        $kurang = new PembayaranCash(
            45000,
            40000
        );

        cek(
            $hasil,
            'Uang kurang',

            ditolak(
                fn() => $kurang->simpan(
                    $db,
                    $pid,
                    $kas
                ),
                DomainException::class
            ),

            'Rp40.000 ditolak'
        );

        
        // 18. PENGUJIAN POLIMORFISME

        $bayar = new PembayaranCash(
            45000,
            50000
        );

        cek(
            $hasil,
            'Polimorfisme',

            Pembayaran::sesuai($p, $bayar) &&

            !Pembayaran::sesuai(
                $p,
                new PembayaranQRIS(
                    45000,
                    false
                )
            ),

            'Tunai cukup, simulasi QRIS belum lunas'
        );

        
        // 19. PENGUJIAN KASIR TIDAK TERSEDIA

        cek(
            $hasil,
            'Kasir tidak ada',

            ditolak(
                fn() => $bayar->simpan(
                    $db,
                    $pid,
                    -1
                ),
                PDOException::class,
                1452
            ),

            'FK kasir menolak ID -1 (1452)'
        );

        
        // 20. PENGUJIAN PEMBAYARAN TUNAI VALID

        $trx = $bayar->simpan(
            $db,
            $pid,
            $kas
        );

        $q = $db->prepare(
            "SELECT id_pesanan,
                    id_kasir,
                    total_bayar,
                    uang_diterima,
                    kembalian,
                    status_pesanan
             FROM transaksi
             JOIN pesanan USING(id_pesanan)
             WHERE id_transaksi = ?"
        );

        $q->execute([$trx]);

        $data = $q->fetch(PDO::FETCH_ASSOC);

        if ($data === false) {
            throw new RuntimeException(
                'Transaksi tidak ditemukan.'
            );
        }

        cek(
            $hasil,
            'Pembayaran tunai',

            (int) $data['id_pesanan'] === $pid &&

            (int) $data['id_kasir'] === $kas &&

            (int) $data['total_bayar'] === 45000 &&

            (int) $data['uang_diterima'] === 50000 &&

            (int) $data['kembalian'] === 5000 &&

            $data['status_pesanan'] === 'Diproses',

            'Kembali Rp5.000 · ' .
            Notifikasi::buatNotifikasi(
                StatusPesanan::from(
                    $data['status_pesanan']
                )
            )
        );

        
        // 21. PENGUJIAN PEMBAYARAN GANDA

        // Memastikan PHP menolak pembayaran kedua

        $ditolakPHP = ditolak(
            fn() => $bayar->simpan(
                $db,
                $pid,
                $kas
            ),
            DomainException::class
        );

        // Memastikan UNIQUE database bekerja

        $duplikat = $db->prepare(
            "INSERT INTO transaksi
            (
                id_pesanan,
                id_kasir,
                total_bayar,
                uang_diterima,
                kembalian
            )
            VALUES (?, ?, ?, ?, ?)"
        );

        $ditolakDB = ditolak(
            fn() => $duplikat->execute([
                $pid,
                $kas,
                45000,
                50000,
                5000
            ]),
            PDOException::class,
            1062
        );

        // Memastikan hanya satu transaksi tersimpan

        $q = $db->prepare(
            "SELECT COUNT(*)
             FROM transaksi
             WHERE id_pesanan = ?"
        );

        $q->execute([$pid]);

        cek(
            $hasil,
            'Pembayaran ganda',

            $ditolakPHP &&
            $ditolakDB &&
            (int) $q->fetchColumn() === 1,

            'PHP menolak pembayaran ulang, UNIQUE 1062, tetap satu transaksi'
        );

    } finally {

        
        // MEMBATALKAN SELURUH PERUBAHAN DATA UJI

        if ($db->inTransaction()) {
            $db->rollBack();
        }
    }

    
    // 22. PENGUJIAN PEMBERSIHAN SELURUH DATA UJI

    $q = $db->prepare(
        "SELECT
            (
                SELECT COUNT(*)
                FROM menu
                WHERE id_menu IN (?, ?, ?)
            ) +
            (
                SELECT COUNT(*)
                FROM pelanggan
                WHERE id_pelanggan = ?
            ) +
            (
                SELECT COUNT(*)
                FROM kasir
                WHERE id_kasir = ?
            ) +
            (
                SELECT COUNT(*)
                FROM pesanan
                WHERE id_pesanan = ?
            ) +
            (
                SELECT COUNT(*)
                FROM detail_pesanan
                WHERE id_pesanan = ?
            ) +
            (
                SELECT COUNT(*)
                FROM transaksi
                WHERE id_pesanan = ?
            )"
    );

    $q->execute([
        $id,
        $tid,
        $hid,
        $pel,
        $kas,
        $pid,
        $pid,
        $pid
    ]);

    $sisa = $q->fetchColumn();

    cek(
        $hasil,
        'Pembersihan data',

        !$db->inTransaction() &&
        $sisa !== false &&
        (int) $sisa === 0,

        'Rollback selesai, tidak ada data uji tersisa di enam tabel'
    );
}