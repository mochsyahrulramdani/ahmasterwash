<?php

declare(strict_types=1);

class Meja
{
    
    // 1. CONSTRUCTOR DAN VALIDASI NOMOR MEJA

    public function __construct(
        private int $nomor
    ) {
        if ($nomor < 1 || $nomor > 99) {
            throw new InvalidArgumentException(
                'Nomor meja di luar batas.'
            );
        }
    }

    
    // 2. GETTER NOMOR MEJA

    public function getNomorMeja(): int
    {
        return $this->nomor;
    }
}