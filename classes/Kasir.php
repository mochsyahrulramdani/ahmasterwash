<?php

declare(strict_types=1);

class Kasir
{
    // Atribut private
    private string $nama;
    private string $username;

    
    // 1. CONSTRUCTOR

    public function __construct(
        string $nama,
        string $username
    ) {
        $this->setNama($nama);
        $this->setUsername($username);
    }

    
    // 2. SETTER NAMA KASIR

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

    
    // 3. GETTER NAMA KASIR

    public function getNama(): string
    {
        return $this->nama;
    }

    
    // 4. SETTER USERNAME

    public function setUsername(string $username): void
    {
        $username = trim($username);

        if (!preg_match(
            '/^[A-Za-z0-9._-]{1,50}$/D',
            $username
        )) {
            throw new InvalidArgumentException(
                'Username harus 1–50 karakter berupa huruf, angka, titik, garis bawah atau tanda hubung.'
            );
        }

        $this->username = $username;
    }

    
    // 5. GETTER USERNAME

    public function getUsername(): string
    {
        return $this->username;
    }

    
    // 6. MENYIMPAN DATA KASIR

    public function simpan(
        PDO $db,
        string $sandi
    ): int {
        // Validasi kata sandi
        if (
            !preg_match('/[^\s\p{Cf}]/u', $sandi)
            || str_contains($sandi, "\0")
        ) {
            throw new InvalidArgumentException(
                'Kata sandi kosong atau tidak valid.'
            );
        }

        // Validasi batas panjang bcrypt
        if (
            PASSWORD_DEFAULT === PASSWORD_BCRYPT
            && strlen($sandi) > 72
        ) {
            throw new InvalidArgumentException(
                'Kata sandi melebihi 72 byte.'
            );
        }

        // Membuat hash kata sandi
        $hash = password_hash(
            $sandi,
            PASSWORD_DEFAULT
        );

        // Menyiapkan query INSERT
        $sql = "INSERT INTO kasir
                (nama_kasir, username, password)
                VALUES (?, ?, ?)";

        $q = $db->prepare($sql);

        try {
            $q->execute([
                $this->nama,
                $this->username,
                $hash
            ]);

        } catch (PDOException $e) {

            // Menangani username yang sudah digunakan
            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new DomainException(
                    'Username sudah digunakan.',
                    0,
                    $e
                );
            }

            // Meneruskan kesalahan database lainnya
            throw $e;
        }

        return (int) $db->lastInsertId();
    }
}