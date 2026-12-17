<?php

declare(strict_types=1);

class Menu
{
    // Daftar kolom tabel menu
    private const KOLOM =
        'id_menu, nama_menu, kategori, harga, status_menu';

    // Atribut private
    private string $nama;
    private string $kategori;
    private int $harga;
    private string $status;

    // ==================================================
    // 1. CONSTRUCTOR
    // ==================================================

    public function __construct(
        private PDO $db,
        string $nama,
        string $kategori,
        int $harga,
        string $status = 'Tersedia'
    ) {
        $this->setNama($nama);
        $this->setKategori($kategori);
        $this->setHarga($harga);
        $this->setStatus($status);
    }

    // ==================================================
    // 2. SETTER NAMA MENU
    // ==================================================

    public function setNama(string $nama): void
    {
        $nama = trim($nama);

        if (
            !preg_match('/^[^\p{Cc}]{1,80}$/uD', $nama)
            || !preg_match('/[^\p{Z}\p{Cf}]/u', $nama)
        ) {
            throw new InvalidArgumentException(
                'Nama menu harus berisi 1–80 karakter.'
            );
        }

        $this->nama = $nama;
    }

    // ==================================================
    // 3. SETTER KATEGORI
    // ==================================================

    public function setKategori(string $kategori): void
    {
        $kategori = trim($kategori);

        if (!in_array(
            $kategori,
            ['Kopi', 'Non-Kopi', 'Makanan'],
            true
        )) {
            throw new InvalidArgumentException(
                'Kategori tidak dikenal.'
            );
        }

        $this->kategori = $kategori;
    }

    // ==================================================
    // 4. SETTER HARGA
    // ==================================================

    public function setHarga(int $harga): void
    {
        if ($harga < 1 || $harga > 10000000) {
            throw new InvalidArgumentException(
                'Harga harus Rp1 sampai Rp10.000.000.'
            );
        }

        $this->harga = $harga;
    }

    // ==================================================
    // 5. SETTER STATUS MENU
    // ==================================================

    public function setStatus(string $status): void
    {
        $status = trim($status);

        if (!in_array(
            $status,
            ['Tersedia', 'Habis'],
            true
        )) {
            throw new InvalidArgumentException(
                'Status menu tidak valid.'
            );
        }

        $this->status = $status;
    }

    // ==================================================
    // 6. GETTER NAMA MENU
    // ==================================================

    public function getNama(): string
    {
        return $this->nama;
    }

    // ==================================================
    // 7. GETTER KATEGORI
    // ==================================================

    public function getKategori(): string
    {
        return $this->kategori;
    }

    // ==================================================
    // 8. GETTER HARGA
    // ==================================================

    public function getHarga(): int
    {
        return $this->harga;
    }

    // ==================================================
    // 9. GETTER STATUS
    // ==================================================

    public function getStatus(): string
    {
        return $this->status;
    }

    // ==================================================
    // 10. VALIDASI ID MENU
    // ==================================================

    private function validasiId(int $id): void
    {
        if ($id < 1 || $id > 2147483647) {
            throw new InvalidArgumentException(
                'ID menu tidak valid.'
            );
        }
    }

    // ==================================================
    // 11. MENGUMPULKAN NILAI ATRIBUT
    // ==================================================

    private function nilai(): array
    {
        return [
            $this->nama,
            $this->kategori,
            $this->harga,
            $this->status
        ];
    }

    // ==================================================
    // 12. CREATE - MENAMBAHKAN DATA MENU
    // ==================================================

    public function tambah(): int
    {
        $sql = "INSERT INTO menu
                (nama_menu, kategori, harga, status_menu)
                VALUES (?, ?, ?, ?)";

        $q = $this->db->prepare($sql);

        $q->execute($this->nilai());

        return (int) $this->db->lastInsertId();
    }

    // ==================================================
    // 13. READ - MENAMPILKAN SELURUH DATA MENU
    // ==================================================

    public function semua(): array
    {
        $sql = "SELECT " . self::KOLOM . "
                FROM menu
                ORDER BY id_menu";

        $q = $this->db->query($sql);

        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    // ==================================================
    // 14. READ - MENCARI MENU BERDASARKAN ID
    // ==================================================

    public function cari(int $id): ?array
    {
        $this->validasiId($id);

        $sql = "SELECT " . self::KOLOM . "
                FROM menu
                WHERE id_menu = ?";

        $q = $this->db->prepare($sql);

        $q->execute([$id]);

        $baris = $q->fetch(PDO::FETCH_ASSOC);

        return $baris === false ? null : $baris;
    }

    // ==================================================
    // 15. UPDATE - MENGUBAH DATA MENU
    // ==================================================

    public function ubah(int $id): bool
    {
        $this->validasiId($id);

        $sql = "UPDATE menu SET
                nama_menu = ?,
                kategori = ?,
                harga = ?,
                status_menu = ?
                WHERE id_menu = ?";

        $q = $this->db->prepare($sql);

        $q->execute([
            ...$this->nilai(),
            $id
        ]);

        return $q->rowCount() === 1
            || $this->cari($id) !== null;
    }

    // ==================================================
    // 16. DELETE - MENGHAPUS DATA MENU
    // ==================================================

    public function hapus(int $id): bool
    {
        $this->validasiId($id);

        $sql = "DELETE FROM menu
                WHERE id_menu = ?";

        $q = $this->db->prepare($sql);

        $q->execute([$id]);

        return $q->rowCount() === 1;
    }

    // ==================================================
    // 17. OVERLOADING DINAMIS
    // ==================================================

    public function __call(
        string $nama,
        array $arg
    ): array {
        if ($nama !== 'cariNama') {
            throw new BadMethodCallException(
                'Metode tidak dikenal.'
            );
        }

        if (
            count($arg) !== 1
            || !is_string($arg[0] ?? null)
            || trim($arg[0]) === ''
        ) {
            throw new InvalidArgumentException(
                'Masukkan satu kata kunci.'
            );
        }

        $sql = "SELECT " . self::KOLOM . "
                FROM menu
                WHERE LOCATE(?, nama_menu) > 0
                ORDER BY id_menu";

        $q = $this->db->prepare($sql);

        $q->execute([
            trim($arg[0])
        ]);

        return $q->fetchAll(PDO::FETCH_ASSOC);
    }
}