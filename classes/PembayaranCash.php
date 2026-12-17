<?php

declare(strict_types=1);

class PembayaranCash extends Pembayaran
{
    
    // 1. CONSTRUCTOR

    public function __construct(
        int $total,
        private int $uang
    ) {
        // Memanggil constructor kelas induk
        parent::__construct($total);

        // Memvalidasi uang yang diterima
        if ($uang < 0) {
            throw new InvalidArgumentException(
                'Uang tidak boleh negatif.'
            );
        }
    }

    
    // 2. MEMPROSES PEMBAYARAN TUNAI

    public function prosesPembayaran(): bool
    {
        return $this->uang >= $this->getTotal();
    }

    
    // 3. MENGHITUNG KEMBALIAN

    public function hitungKembalian(): int
    {
        if (!$this->prosesPembayaran()) {
            throw new DomainException(
                'Uang kurang.'
            );
        }

        return $this->uang - $this->getTotal();
    }

    
    // 4. MENYIMPAN TRANSAKSI PEMBAYARAN

    public function simpan(
        PDO $db,
        int $idPesanan,
        int $idKasir
    ): int {
        // Memastikan transaksi database aktif
        if (!$db->inTransaction()) {
            throw new LogicException(
                'Mulai transaksi terlebih dahulu.'
            );
        }

        // Memeriksa kecukupan uang dan menghitung kembalian
        $kembalian = $this->hitungKembalian();

        // Menentukan status yang diperbolehkan
        $menunggu = StatusPesanan::MENUNGGU_PEMBAYARAN->value;

        
        // 5. MEMERIKSA DATA PESANAN

        $sql = "SELECT total_harga, status_pesanan
                FROM pesanan
                WHERE id_pesanan = ?
                FOR UPDATE";

        $q = $db->prepare($sql);

        $q->execute([$idPesanan]);

        $data = $q->fetch(PDO::FETCH_ASSOC);

        $q->closeCursor();

        // Memastikan pesanan ditemukan
        if ($data === false) {
            throw new DomainException(
                'Pesanan tidak ditemukan.'
            );
        }

        // Memastikan pesanan masih menunggu pembayaran
        if ($data['status_pesanan'] !== $menunggu) {
            throw new DomainException(
                'Pesanan tidak lagi menunggu pembayaran.'
            );
        }

        // Memastikan total sesuai dengan database
        if ((int) $data['total_harga'] !== $this->getTotal()) {
            throw new DomainException(
                'Total tagihan tidak sesuai.'
            );
        }

        
        // 6. MENYIMPAN DATA TRANSAKSI

        $sql = "INSERT INTO transaksi
                (
                    id_pesanan,
                    id_kasir,
                    total_bayar,
                    uang_diterima,
                    kembalian
                )
                VALUES (?, ?, ?, ?, ?)";

        $q = $db->prepare($sql);

        $q->execute([
            $idPesanan,
            $idKasir,
            $this->getTotal(),
            $this->uang,
            $kembalian
        ]);

        // Mengambil ID transaksi yang baru dibuat
        $id = (int) $db->lastInsertId();

        
        // 7. MEMPERBARUI STATUS PESANAN

        $sql = "UPDATE pesanan
                SET status_pesanan = ?
                WHERE id_pesanan = ?
                AND status_pesanan = ?";

        $q = $db->prepare($sql);

        $q->execute([
            StatusPesanan::DIPROSES->value,
            $idPesanan,
            $menunggu
        ]);

        // Memastikan status berhasil diperbarui
        if ($q->rowCount() !== 1) {
            throw new RuntimeException(
                'Status pesanan gagal diperbarui.'
            );
        }

        // Mengembalikan ID transaksi
        return $id;
    }
}