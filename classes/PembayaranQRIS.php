<?php

declare(strict_types=1);

class PembayaranQRIS extends Pembayaran
{
    
    // 1. CONSTRUCTOR

    public function __construct(
        int $total,
        private bool $simulasiLunas
    ) {
        // Memanggil constructor kelas induk
        parent::__construct($total);
    }


    // 2. SIMULASI PROSES PEMBAYARAN QRIS

    public function prosesPembayaran(): bool
    {
        return $this->simulasiLunas;
    }
}