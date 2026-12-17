<?php

declare(strict_types=1);

class Notifikasi
{
    
    // 1. MEMBUAT INFORMASI STATUS PESANAN

    public static function buatNotifikasi(
        StatusPesanan $status
    ): string {
        return 'Status pesanan: ' . $status->value;
    }
}