<?php

declare(strict_types=1);

abstract class Pembayaran
{
    
    // 1. CONSTRUCTOR DAN VALIDASI TOTAL TAGIHAN

    public function __construct(
        private int $total
    ) {
        if ($total <= 0) {
            throw new InvalidArgumentException(
                'Tagihan tidak valid.'
            );
        }
    }

    
    // 2. GETTER TOTAL TAGIHAN

    protected function getTotal(): int
    {
        return $this->total;
    }

    
    // 3. ABSTRACT METHOD

    abstract public function prosesPembayaran(): bool;

    
    // 4. MEMERIKSA KESESUAIAN PEMBAYARAN

    public static function sesuai(
        Pesanan $pesanan,
        Pembayaran $bayar
    ): bool {
        return $pesanan->getTotal()
            === $bayar->getTotal()
            && $bayar->prosesPembayaran();
    }
}