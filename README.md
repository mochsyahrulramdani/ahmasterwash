# Ah Master Wash Cafe

**Proyek UAS Pemrograman Berorientasi Objek · Kelompok 4 · Kelas 3B**

Aplikasi ini dirancang agar pelanggan Ah Master Wash Cafe dapat memindai kode QR di meja, memilih menu, dan mengirim pesanan ke kasir. Kasir kemudian memeriksa pesanan dan mencatat pembayaran.

**Versi Tugas 2 — Perancangan database dan kelas (target 40%)**

Versi ini menyediakan demo untuk menguji pengelolaan menu, pencatatan pesanan, dan pembayaran tunai. Halaman pelanggan, pemindaian QR meja, dan dasbor kasir masih dalam tahap pengembangan. Pembayaran QRIS hanya disimulasikan untuk menguji polimorfisme.

## Menjalankan demo di XAMPP

Gunakan PHP 8.1 atau lebih baru dengan ekstensi `pdo_mysql` dan dukungan sesi. Proyek menggunakan InnoDB dengan MariaDB 10.4+ atau MySQL 8.0.16+. PHP 8.1 diperlukan untuk enum `StatusPesanan`.

1. Unduh dan ekstrak proyek. Salin folder yang berisi `demo_crud.php` ke `C:\xampp\htdocs\ahmasterwash`. Pastikan berkas tersebut berada langsung di dalam folder `ahmasterwash`.
2. Jalankan **Apache** dan **MySQL** melalui XAMPP Control Panel.
3. Buka [phpMyAdmin](http://localhost/phpmyadmin/). Dari halaman utama server, pilih **Import**, unggah [database/schema.sql](database/schema.sql), lalu klik **Go** atau **Kirim**. Skrip membuat database `ah_master_wash` beserta enam tabel.
4. Periksa [config/config.example.php](config/config.example.php). Jika pengaturan lokal berbeda, salin berkas tersebut menjadi `config/config.local.php`, lalu sesuaikan host, port, nama pengguna, dan kata sandi. Konfigurasi lokal akan dimuat secara otomatis.
5. Buka [demo CRUD](http://localhost/ahmasterwash/demo_crud.php) dan klik **Jalankan Uji CRUD**. Hasil yang diharapkan adalah **22 uji lulus**.

> Gunakan database uji baru. Impor ulang tidak memperbarui struktur tabel lama. Jalankan demo hanya di komputer lokal dan tambahkan `config/config.local.php` ke `.gitignore` agar kredensial pribadi tidak masuk ke GitHub.

### Alternatif melalui PowerShell

Setelah database dan konfigurasi siap, jalankan kedua perintah berikut.

```powershell
Set-Location C:\xampp\htdocs\ahmasterwash
& C:\xampp\php\php.exe .\demo_crud.php
```

## Pengujian

| Nomor | Skenario |
|---|---|
| 1–7 | Koneksi PDO, tambah, baca, cari, ubah, dan hapus menu |
| 8–11 | Penolakan nama kosong, harga negatif, argumen keliru, dan jumlah nol |
| 12–16 | Referensi menu dan pelanggan, total pesanan, perlindungan riwayat, dan harga saat pemesanan |
| 17–21 | Uang kurang, polimorfisme, validasi kasir, pembayaran tunai, dan pencegahan pembayaran ganda |
| 22 | Pembatalan perubahan data uji melalui `rollBack()` |

**Contoh pesanan meja 7.** Dua kopi seharga Rp20.000 per gelas dan satu es teh seharga Rp5.000 menghasilkan tagihan Rp45.000. Ketika kasir menerima Rp50.000, sistem menghitung kembalian Rp5.000 dan mengubah status pesanan menjadi **Diproses**.

Pada pengujian dengan PHP 8.4.27 dan MariaDB 10.4.32, seluruh 22 skenario lulus. Di browser, pengujian hanya berjalan melalui POST dengan token CSRF. Membuka halaman melalui GET hanya menampilkan formulir.

Data fiktif dibatalkan setelah pengujian. Karena itu, tabel bisa tetap kosong di phpMyAdmin meskipun demo berhasil. Nomor otomatis dapat bertambah setiap kali demo dijalankan.

## Struktur proyek

| Lokasi | Fungsi |
|---|---|
| [database/schema.sql](database/schema.sql) | Membuat tabel, relasi, dan aturan validasi |
| [config/Database.php](config/Database.php) | Menginisialisasi PDO dengan `ERRMODE_EXCEPTION` dan `FETCH_ASSOC` |
| [bootstrap.php](bootstrap.php) | Memuat kelas PHP secara otomatis |
| [classes/](classes/) | Menyimpan kelas aplikasi dan enum status pesanan |
| [uji.php](uji.php) | Mendefinisikan 22 skenario pengujian |
| [demo_crud.php](demo_crud.php) | Menjalankan demo melalui browser atau terminal |

## Database dan penerapan PBO

- **Relasi data.** Tabel `pelanggan` terhubung ke `pesanan`. Tabel `detail_pesanan` menghubungkan pesanan dengan `menu` dan menyimpan harga saat pemesanan. Tabel `transaksi` mencatat pembayaran yang diproses oleh `kasir`. Batasan `UNIQUE` pada `transaksi.id_pesanan` mencegah pembayaran ganda.
- **Enkapsulasi dan CRUD.** Kelas [Menu](classes/Menu.php) memvalidasi atribut privat melalui setter. Method `tambah()`, `semua()`, `cari()`, `ubah()`, dan `hapus()` mengelola data melalui PDO. Pencarian nama menggunakan `__call()`.
- **Komposisi.** Kelas [Pesanan](classes/Pesanan.php) membentuk objek `DetailPesanan` dan menjumlahkan subtotal setiap item.
- **Abstraksi, pewarisan, dan polimorfisme.** Kelas `PembayaranCash` dan `PembayaranQRIS` mewarisi kelas abstrak [Pembayaran](classes/Pembayaran.php) dan menerapkan `prosesPembayaran()` sesuai metode pembayaran.

## Kendala umum

| Kendala | Langkah pemeriksaan |
|---|---|
| Halaman menampilkan 404 | Periksa apakah folder proyek bertumpuk setelah ekstraksi dan pastikan Apache aktif. |
| Koneksi database gagal | Periksa layanan MySQL, port, kredensial lokal, dan nama database `ah_master_wash`. |
| Muncul `could not find driver` | Periksa ekstensi `pdo_mysql` pada PHP yang digunakan, lalu mulai ulang Apache. |
| Token tidak valid atau 403 | Aktifkan cookie, buka kembali halaman demo, lalu klik tombol pengujian dari halaman tersebut. |

## Tim pengembang

Program Studi Teknik Informatika, Fakultas Sains dan Teknologi  
Universitas Muhammadiyah Sukabumi · 2026  
Dosen pengampu **Prajoko, M.Kom.**

| Nama | NIM |
|---|---|
| Nawal Almunawar Faras Azhari | 2530521033 |
| Muhamad Davy Ramadhan | 2530521040 |
| Mochamad Syahrul Ramdani | 2530521042 |
| Nadhifa Dewi Hikmah Maulida | 2530521057 |
