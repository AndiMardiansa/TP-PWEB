<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
requireLogin();

$base_url = '';
$judul_halaman = 'Konfirmasi Reservasi';

$kode = $_GET['kode'] ?? '';

$stmt = $pdo->prepare(
    "SELECT r.*, a.nama_alat FROM reservasi r
     JOIN alat a ON a.id = r.alat_id
     WHERE r.kode_booking = ? AND r.pengguna_id = ?
     ORDER BY r.id ASC"
);
$stmt->execute([$kode, $_SESSION['user_id']]);
$item_reservasi = $stmt->fetchAll();

$grand_total = array_sum(array_column($item_reservasi, 'total_biaya'));
$status_umum = $item_reservasi[0]['status'] ?? null;

require_once 'includes/header.php';
?>

<section class="section">
    <div class="container">
        <?php tampilkanFlash(); ?>

        <?php if (empty($item_reservasi)): ?>
            <div class="flash flash-gagal">Kode booking tidak ditemukan.</div>
            <a href="katalog.php" class="btn btn-dark">Kembali ke Katalog</a>
        <?php else: ?>
            <div class="tiket-booking">
                <p style="opacity:0.8; margin-bottom:4px;">Kode Booking Kamu</p>
                <div class="kode"><?= bersihkan($kode) ?></div>

                <?php foreach ($item_reservasi as $item): ?>
                    <p style="margin-bottom:6px;">
                        <strong><?= bersihkan($item['nama_alat']) ?></strong> &times; <?= (int) $item['jumlah'] ?> unit
                        &middot; <?= date('d M Y', strtotime($item['tanggal_mulai'])) ?> &rarr; <?= date('d M Y', strtotime($item['tanggal_selesai'])) ?>
                        &middot; <?= formatRupiah($item['total_biaya']) ?>
                    </p>
                <?php endforeach; ?>

                <p style="margin-top:14px;">Total keseluruhan: <strong><?= formatRupiah($grand_total) ?></strong></p>
                <span class="status-pill status-<?= $status_umum ?>"><?= ucfirst($status_umum) ?></span>
            </div>

            <div class="trail-divider"><span>Langkah selanjutnya</span></div>
            <p>Simpan kode booking di atas. Admin akan meninjau reservasi kamu, lalu status akan berubah menjadi <strong>Disetujui</strong> atau <strong>Ditolak</strong>. Cek statusnya kapan saja lewat halaman <a href="status-pesanan.php" style="text-decoration:underline;">Pesanan Saya</a>.</p>

            <a href="status-pesanan.php" class="btn btn-primary">Lihat Pesanan Saya</a>
            <a href="katalog.php" class="btn btn-outline" style="background: var(--hijau-tua); border-color: var(--hijau-tua); color: var(--krem);">Sewa Alat Lain</a>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
