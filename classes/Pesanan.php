<?php

declare(strict_types=1);

class Pesanan
{
    // Menyimpan kumpulan objek DetailPesanan
    private array $detail = [];

    
    // 1. CONSTRUCTOR

    public function __construct(
        private PDO $db
    ) {
    }

    
    // 2. MENYIMPAN PESANAN

    public function simpan(
        int $pelanggan,
        Meja $meja,
        array $keranjang
    ): int {
        // Mengosongkan detail pesanan sebelumnya
        $this->detail = [];

        // Memastikan transaksi database aktif
        if (!$this->db->inTransaction()) {
            throw new LogicException(
                'Transaksi database belum dimulai.'
            );
        }

        // Validasi keranjang kosong
        if ($keranjang === []) {
            throw new InvalidArgumentException(
                'Keranjang kosong.'
            );
        }

        
        // 3. VALIDASI SELURUH ISI KERANJANG

        foreach ($keranjang as $id => $jumlah) {

            // Validasi ID menu
            if (
                !is_int($id)
                || $id < 1
                || $id > 2147483647
            ) {
                throw new InvalidArgumentException(
                    'ID menu tidak valid.'
                );
            }

            // Validasi jumlah pesanan
            if (
                !is_int($jumlah)
                || $jumlah < 1
                || $jumlah > 99
            ) {
                throw new InvalidArgumentException(
                    'Jumlah harus bilangan bulat 1–99.'
                );
            }
        }

        // Mengurutkan ID menu
        ksort($keranjang, SORT_NUMERIC);

        
        // 4. MENGAMBIL HARGA MENU DARI DATABASE

        $sql = "SELECT harga
                FROM menu
                WHERE id_menu = ?
                AND status_menu = 'Tersedia'
                FOR UPDATE";

        $q = $this->db->prepare($sql);

        // Menampung detail sementara
        $detail = [];

        foreach ($keranjang as $id => $jumlah) {

            $q->execute([$id]);

            $harga = $q->fetchColumn();

            $q->closeCursor();

            // Memastikan menu tersedia
            if ($harga === false) {
                throw new DomainException(
                    "Menu ID $id tidak ditemukan atau habis."
                );
            }

            // Membuat objek DetailPesanan
            $item = new DetailPesanan(
                $id,
                $jumlah,
                (int) $harga
            );

            // Menambahkan objek ke dalam array
            $detail[] = $item;
        }

        
        // 5. MENYIMPAN DATA PESANAN

        $sql = "INSERT INTO pesanan
                (
                    id_pelanggan,
                    nomor_meja,
                    total_harga,
                    status_pesanan
                )
                VALUES (?, ?, ?, ?)";

        $q = $this->db->prepare($sql);

        $q->execute([
            $pelanggan,
            $meja->getNomorMeja(),
            self::jumlahkan($detail),
            StatusPesanan::MENUNGGU_PEMBAYARAN->value
        ]);

        // Mengambil ID pesanan yang baru dibuat
        $idPesanan = (int) $this->db->lastInsertId();

        
        // 6. MENYIMPAN SELURUH DETAIL PESANAN

        foreach ($detail as $item) {
            $item->simpan(
                $this->db,
                $idPesanan
            );
        }

        // Memperbarui atribut setelah seluruh detail berhasil
        $this->detail = $detail;

        // Mengembalikan ID pesanan
        return $idPesanan;
    }

    
    // 7. MENJUMLAHKAN SELURUH SUBTOTAL

    private static function jumlahkan(
        array $detail
    ): int {
        $total = 0;

        foreach ($detail as $item) {
            $total += $item->hitungSubtotal();
        }

        return $total;
    }

    
    // 8. MENGHITUNG TOTAL PESANAN

    public function hitungTotal(): int
    {
        return self::jumlahkan($this->detail);
    }

    
    // 9. GETTER TOTAL PESANAN

    public function getTotal(): int
    {
        return $this->hitungTotal();
    }
}