<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
requireLogin();

$base_url = '';
$halaman_aktif = 'keranjang';
$judul_halaman = 'Keranjang';
$aksi = $_GET['aksi'] ?? 'daftar';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

// ---------- Tambah item ke keranjang ----------
if ($aksi === 'tambah' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        setFlash('gagal', 'Sesi form sudah kedaluwarsa, silakan coba lagi.');
        redirect('katalog.php');
    }

    $alat_id         = (int) ($_POST['alat_id'] ?? 0);
    $jumlah          = (int) ($_POST['jumlah'] ?? 1);
    $tanggal_mulai   = $_POST['tanggal_mulai'] ?? '';
    $tanggal_selesai = $_POST['tanggal_selesai'] ?? '';
    $hari_ini        = date('Y-m-d');

    $stmt = $pdo->prepare("SELECT * FROM alat WHERE id = ?");
    $stmt->execute([$alat_id]);
    $alat = $stmt->fetch();

    $gagal = null;
    if (!$alat) {
        $gagal = 'Alat tidak ditemukan.';
    } elseif ($alat['status'] !== 'tersedia') {
        $gagal = 'Alat sedang tidak tersedia.';
    } elseif ($jumlah < 1) {
        $gagal = 'Jumlah unit minimal 1.';
    } elseif ($tanggal_mulai === '' || $tanggal_selesai === '' || $tanggal_mulai < $hari_ini || $tanggal_selesai < $tanggal_mulai) {
        $gagal = 'Rentang tanggal tidak valid.';
    } else {
        $sisa = cekKetersediaan($pdo, $alat_id, $tanggal_mulai, $tanggal_selesai, $jumlah);
        if ($sisa === false) {
            $gagal = 'Maaf, stok alat tidak mencukupi pada rentang tanggal tersebut.';
        }
    }

    if ($gagal) {
        setFlash('gagal', $gagal);
        redirect('detail-alat.php?id=' . $alat_id);
    }

    $stmt = $pdo->prepare(
        "INSERT INTO keranjang (pengguna_id, alat_id, jumlah, tanggal_mulai, tanggal_selesai)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([$_SESSION['user_id'], $alat_id, $jumlah, $tanggal_mulai, $tanggal_selesai]);

    setFlash('sukses', bersihkan($alat['nama_alat']) . ' berhasil ditambahkan ke keranjang.');
    redirect('keranjang.php');
}

// ---------- Hapus item dari keranjang ----------
if ($aksi === 'hapus' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM keranjang WHERE id = ? AND pengguna_id = ?");
    $stmt->execute([$id, $_SESSION['user_id']]);
    setFlash('sukses', 'Item berhasil dihapus dari keranjang.');
    redirect('keranjang.php');
}

// ---------- Ambil isi keranjang ----------
$stmt = $pdo->prepare(
    "SELECT k.*, a.nama_alat, a.harga_per_hari, a.foto, a.stok, a.status AS status_alat
     FROM keranjang k
     JOIN alat a ON a.id = k.alat_id
     WHERE k.pengguna_id = ?
     ORDER BY k.created_at DESC"
);
$stmt->execute([$_SESSION['user_id']]);
$item_keranjang = $stmt->fetchAll();

$grand_total = 0;
foreach ($item_keranjang as &$item) {
    $item['total_hari'] = hitungJumlahHari($item['tanggal_mulai'], $item['tanggal_selesai']);
    $item['subtotal']   = $item['total_hari'] * $item['jumlah'] * (int) $item['harga_per_hari'];
    $grand_total += $item['subtotal'];
}
unset($item);

require_once 'includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-head">
            <p>Alat yang akan kamu sewa</p>
            <h2>Keranjang</h2>
        </div>

        <?php tampilkanFlash(); ?>

        <?php if (empty($item_keranjang)): ?>
            <div class="flash flash-info">Keranjang kamu masih kosong. Yuk pilih alat dari <a href="katalog.php" style="text-decoration:underline;">katalog</a>.</div>
        <?php else: ?>
            <div class="tabel-wrap">
                <table>
                    <thead>
                        <tr><th>Alat</th><th>Tanggal Sewa</th><th>Jumlah</th><th>Subtotal</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($item_keranjang as $item): ?>
                            <tr>
                                <td>
                                    <strong><?= bersihkan($item['nama_alat']) ?></strong><br>
                                    <small style="color:var(--hijau-lumut);"><?= formatRupiah($item['harga_per_hari']) ?> / hari</small>
                                </td>
                                <td>
                                    <?= date('d/m/Y', strtotime($item['tanggal_mulai'])) ?> &rarr; <?= date('d/m/Y', strtotime($item['tanggal_selesai'])) ?>
                                    <br><small style="color:var(--hijau-lumut);"><?= $item['total_hari'] ?> hari</small>
                                </td>
                                <td><?= (int) $item['jumlah'] ?> unit</td>
                                <td><strong><?= formatRupiah($item['subtotal']) ?></strong></td>
                                <td>
                                    <form method="post" action="keranjang.php?aksi=hapus" onsubmit="return confirm('Hapus item ini dari keranjang?');" style="margin:0;">
                                        <input type="hidden" name="id" value="<?= $item['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="ringkasan-biaya" style="max-width:360px; margin-left:auto;">
                <div class="baris total"><span>Total Keseluruhan</span><span><?= formatRupiah($grand_total) ?></span></div>
            </div>

            <div class="flex" style="justify-content:flex-end; margin-top:20px; gap:12px;">
                <a href="katalog.php" class="btn btn-outline" style="color:var(--hijau-tua); border-color:var(--hijau-tua);">Tambah Alat Lain</a>
                <a href="checkout.php" class="btn btn-primary">Checkout</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
