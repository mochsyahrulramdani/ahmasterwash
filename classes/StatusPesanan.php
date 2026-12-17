<?php

declare(strict_types=1);

enum StatusPesanan: string
{
    // Pesanan belum dibayar
    case MENUNGGU_PEMBAYARAN = 'Menunggu pembayaran';

    // Pesanan sedang diproses
    case DIPROSES = 'Diproses';

    // Pesanan telah selesai
    case SELESAI = 'Selesai';
}