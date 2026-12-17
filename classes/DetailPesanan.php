<?php

declare(strict_types=1);

class DetailPesanan
{
    
    // 1. CONSTRUCTOR DAN VALIDASI DATA

    public function __construct(
        private int $idMenu,
        private int $jumlah,
        private int $harga
    ) {
        // Validasi ID menu
        if (
            $idMenu < 1 ||
            $idMenu > 2147483647
        ) {
            throw new InvalidArgumentException(
                'ID menu tidak valid.'
            );
        }

        // Validasi jumlah pesanan
        if ($jumlah < 1 || $jumlah > 99) {
            throw new InvalidArgumentException(
                'Jumlah harus 1–99.'
            );
        }

        // Validasi harga satuan
        if ($harga < 1 || $harga > 10000000) {
            throw new InvalidArgumentException(
                'Harga satuan tidak valid.'
            );
        }
    }

    
    // 2. MENGHITUNG SUBTOTAL

    public function hitungSubtotal(): int
    {
        return $this->jumlah * $this->harga;
    }

    
    // 3. MENYIMPAN DETAIL PESANAN

    public function simpan(
        PDO $db,
        int $id
    ): void {
        // Memastikan transaksi database aktif
        if (!$db->inTransaction()) {
            throw new LogicException(
                'Transaksi database belum dimulai.'
            );
        }

        // Validasi ID pesanan
        if ($id < 1 || $id > 2147483647) {
            throw new InvalidArgumentException(
                'ID pesanan tidak valid.'
            );
        }

        // Menyiapkan query INSERT
        $sql = "INSERT INTO detail_pesanan
                (
                    id_pesanan,
                    id_menu,
                    jumlah,
                    harga_satuan,
                    subtotal
                )
                VALUES (?, ?, ?, ?, ?)";

        $q = $db->prepare($sql);

        // Menjalankan query
        $q->execute([
            $id,
            $this->idMenu,
            $this->jumlah,
            $this->harga,
            $this->hitungSubtotal()
        ]);
    }
}