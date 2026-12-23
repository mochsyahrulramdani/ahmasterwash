<?php

declare(strict_types=1);

ini_set('display_errors', '0');
session_start();
require_once __DIR__ . '/bootstrap.php';

function h(string $t): string
{
    return htmlspecialchars($t, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rp(int $n): string
{
    return 'Rp' . number_format($n, 0, ',', '.');
}

// Simpan pesan lalu muat ulang halaman, supaya refresh tidak mengirim ulang
function kembali(string $pesan, string $url = 'index.php'): never
{
    $_SESSION['pesan'] = $pesan;
    header('Location: ' . $url);
    exit;
}

$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$halaman = ($_GET['halaman'] ?? '') === 'kasir' ? 'kasir' : 'pesan';
$pesan = $_SESSION['pesan'] ?? '';
unset($_SESSION['pesan']);
$menu = [];
$daftar = [];

try {
    $database = new Database();
    $db = $database->getKoneksi();

    // Ambil menu yang tersedia
    $contoh = new Menu($db, 'Contoh', 'Kopi', 1000);
    foreach ($contoh->semua() as $m) {
        if ($m['status_menu'] === $contoh->getStatus()) {
            $menu[(int) $m['id_menu']] = $m;
        }
    }

    // ===== PROSES FORMULIR =====
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf'], (string) ($_POST['token'] ?? ''))) {
            http_response_code(403);
            exit('Token tidak valid. Buka ulang halaman.');
        }

        $aksi = $_POST['aksi'] ?? '';
        $urlKasir = 'index.php?halaman=kasir';

        if ($aksi === 'pesan') {
            $nama = trim((string) ($_POST['nama'] ?? ''));
            $meja = (int) ($_POST['meja'] ?? 0);
            $item = [];

            foreach ((array) ($_POST['jumlah'] ?? []) as $id => $jumlah) {
                $jumlah = (int) $jumlah;
                if (isset($menu[$id]) && $jumlah > 0 && $jumlah <= 50) {
                    $item[$id] = $jumlah;
                }
            }

            if ($nama === '' || $meja < 1 || !$item) {
                kembali('Isi nama, nomor meja, dan pilih minimal satu menu.');
            }

            $db->beginTransaction();
            try {
                $idPelanggan = (new Pelanggan($nama))->simpan($db);
                $p = new Pesanan($db);
                $idPesanan = $p->simpan($idPelanggan, new Meja($meja), $item);
                $db->commit();
            } catch (Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $e;
            }

            kembali("Pesanan #$idPesanan terkirim. Bayar " . rp($p->getTotal()) . ' di kasir.');
        }

        if ($aksi === 'login') {
            $q = $db->prepare('SELECT id_kasir, password FROM kasir WHERE username = ?');
            $q->execute([(string) ($_POST['username'] ?? '')]);
            $k = $q->fetch();

            if ($k && password_verify((string) ($_POST['password'] ?? ''), $k['password'])) {
                session_regenerate_id(true);
                $_SESSION['id_kasir'] = (int) $k['id_kasir'];
                kembali('', $urlKasir);
            }
            kembali('Username atau password salah.', $urlKasir);
        }

        if ($aksi === 'logout') {
            unset($_SESSION['id_kasir']);
            kembali('Sudah keluar.', $urlKasir);
        }

        if ($aksi === 'bayar' && isset($_SESSION['id_kasir'])) {
            $id = (int) ($_POST['id_pesanan'] ?? 0);

            // Total diambil dari database, bukan dari browser
            $q = $db->prepare('SELECT total_harga FROM pesanan WHERE id_pesanan = ?');
            $q->execute([$id]);

            try {
                $bayar = new PembayaranCash((int) $q->fetchColumn(), (int) ($_POST['uang'] ?? 0));
                $bayar->simpan($db, $id, $_SESSION['id_kasir']);
                kembali("Pesanan #$id lunas. Kembalian " . rp($bayar->hitungKembalian()), $urlKasir);
            } catch (InvalidArgumentException | DomainException $e) {
                kembali($e->getMessage(), $urlKasir);
            }
        }
    }

    // ===== DATA UNTUK KASIR =====
    if ($halaman === 'kasir' && isset($_SESSION['id_kasir'])) {
        $q = $db->prepare(
            'SELECT p.id_pesanan, p.nomor_meja, p.total_harga, pl.nama_pelanggan,
                    GROUP_CONCAT(CONCAT(d.jumlah, " x ", m.nama_menu) SEPARATOR ", ") AS isi
             FROM pesanan p
             JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
             JOIN detail_pesanan d ON d.id_pesanan = p.id_pesanan
             JOIN menu m ON m.id_menu = d.id_menu
             WHERE p.status_pesanan = ?
             GROUP BY p.id_pesanan, p.nomor_meja, p.total_harga, pl.nama_pelanggan
             ORDER BY p.id_pesanan'
        );
        $q->execute([StatusPesanan::MENUNGGU_PEMBAYARAN->value]);
        $daftar = $q->fetchAll();
    }
} catch (Throwable $e) {
    error_log('[Cafe] ' . get_class($e) . ': ' . $e->getMessage());
    $pesan = 'Terjadi kesalahan. Cek log PHP.';
}

$token = h($_SESSION['csrf']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ah Master Wash Cafe</title>
  <style>
    * { box-sizing: border-box; }
    body { max-width: 640px; margin: 0 auto; padding: 16px; background: #f5f3ed; color: #213e38; font: 16px/1.5 Arial, sans-serif; }
    header { background: #153f36; color: #fff; padding: 16px 20px; border-radius: 14px; }
    header h1 { margin: 0; font-size: 22px; }
    header a { color: #efce91; margin-right: 12px; }
    .kartu { background: #fff; border-radius: 10px; padding: 14px; margin: 12px 0; }
    .menu { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
    .menu small { display: block; }
    input { width: 100%; padding: 10px; margin: 4px 0 10px; font-size: 16px; }
    .menu input { width: 80px; margin: 0; }
    button { background: #efce91; color: #213e38; border: 0; border-radius: 7px; padding: 12px 18px; font-weight: bold; font-size: 16px; cursor: pointer; }
  </style>
</head>
<body>
  <header>
    <h1>Ah Master Wash Cafe</h1>
    <a href="index.php">Pesan</a>
    <a href="index.php?halaman=kasir">Kasir</a>
  </header>

  <p role="status"><strong><?= h($pesan) ?></strong></p>

<?php if ($halaman === 'pesan'): ?>

  <form method="post">
    <input type="hidden" name="token" value="<?= $token ?>">

    <?php foreach ($menu as $id => $m): ?>
      <label class="kartu menu">
        <span>
          <strong><?= h($m['nama_menu']) ?></strong>
          <small><?= h($m['kategori']) ?> · <?= rp((int) $m['harga']) ?></small>
        </span>
        <input type="number" name="jumlah[<?= $id ?>]" data-harga="<?= (int) $m['harga'] ?>" value="0" min="0" max="50">
      </label>
    <?php endforeach; ?>

    <?php if (!$menu): ?><p>Belum ada menu.</p><?php endif; ?>

    <div class="kartu">
      <label>Nama <input name="nama" required maxlength="50"></label>
      <label>Nomor meja <input name="meja" type="number" min="1" required></label>
      <p>Total: <strong id="total">Rp0</strong></p>
      <button name="aksi" value="pesan">Kirim Pesanan</button>
    </div>
  </form>

<?php elseif (!isset($_SESSION['id_kasir'])): ?>

  <form method="post" class="kartu">
    <input type="hidden" name="token" value="<?= $token ?>">
    <label>Username <input name="username" required></label>
    <label>Password <input name="password" type="password" required></label>
    <button name="aksi" value="login">Masuk</button>
  </form>

<?php else: ?>

  <p><a href="index.php?halaman=kasir">Muat ulang pesanan</a></p>

  <?php if (!$daftar): ?><p>Tidak ada pesanan yang menunggu pembayaran.</p><?php endif; ?>

  <?php foreach ($daftar as $p): ?>
    <form method="post" class="kartu">
      <strong>#<?= (int) $p['id_pesanan'] ?> · Meja <?= (int) $p['nomor_meja'] ?> · <?= h($p['nama_pelanggan']) ?></strong>
      <p><?= h($p['isi']) ?></p>
      <p>Total: <strong><?= rp((int) $p['total_harga']) ?></strong></p>
      <input type="hidden" name="token" value="<?= $token ?>">
      <input type="hidden" name="id_pesanan" value="<?= (int) $p['id_pesanan'] ?>">
      <label>Uang diterima <input name="uang" type="number" min="<?= (int) $p['total_harga'] ?>" required></label>
      <button name="aksi" value="bayar">Bayar Tunai</button>
    </form>
  <?php endforeach; ?>

  <form method="post">
    <input type="hidden" name="token" value="<?= $token ?>">
    <button name="aksi" value="logout">Keluar</button>
  </form>

<?php endif; ?>

  <script>
    const isian = document.querySelectorAll("[data-harga]");
    isian.forEach((i) => i.addEventListener("input", () => {
      let total = 0;
      isian.forEach((x) => total += x.dataset.harga * x.value);
      document.querySelector("#total").textContent = "Rp" + total.toLocaleString("id-ID");
    }));
  </script>
</body>
</html>