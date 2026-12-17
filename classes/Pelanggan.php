<?php

declare(strict_types=1);

class Pelanggan
{
    // Atribut private
    private string $nama;

    // ==================================================
    // 1. CONSTRUCTOR
    // ==================================================

    public function __construct(string $nama)
    {
        $this->setNama($nama);
    }

    // ==================================================
    // 2. SETTER NAMA PELANGGAN
    // ==================================================

    public function setNama(string $nama): void
    {
        $nama = trim($nama);

        if (
            !preg_match('/^[^\p{Cc}]{1,80}$/uD', $nama)
            || !preg_match('/[^\p{Z}\p{Cf}]/u', $nama)
        ) {
            throw new InvalidArgumentException(
                'Nama harus berisi 1–80 karakter.'
            );
        }

        $this->nama = $nama;
    }

    // ==================================================
    // 3. GETTER NAMA PELANGGAN
    // ==================================================

    public function getNama(): string
    {
        return $this->nama;
    }

    // ==================================================
    // 4. MENYIMPAN DATA PELANGGAN
    // ==================================================

    public function simpan(PDO $db): int
    {
        $sql = "INSERT INTO pelanggan
                (nama_pelanggan)
                VALUES (?)";

        $q = $db->prepare($sql);

        $q->execute([
            $this->nama
        ]);

        return (int) $db->lastInsertId();
    }
}