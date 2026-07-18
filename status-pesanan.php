<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
requireLogin();

$base_url = '';
$halaman_aktif = 'status';
$judul_halaman = 'Pesanan Saya';

$stmt = $pdo->prepare(
    "SELECT r.*, a.nama_alat FROM reservasi r
     JOIN alat a ON a.id = r.alat_id
     WHERE r.pengguna_id = ?
     ORDER BY r.created_at DESC, r.id ASC"
);
$stmt->execute([$_SESSION['user_id']]);
$baris = $stmt->fetchAll();

// Kelompokkan tiap baris reservasi berdasarkan kode_booking, karena satu kode
// bisa mencakup beberapa alat sekaligus (hasil checkout dari keranjang).
$pesanan = [];
foreach ($baris as $r) {
    $kode = $r['kode_booking'];
    if (!isset($pesanan[$kode])) {
        $pesanan[$kode] = [
            'kode'             => $kode,
            'nama_alat'        => [],
            'tanggal_mulai'    => $r['tanggal_mulai'],
            'tanggal_selesai'  => $r['tanggal_selesai'],
            'total'            => 0,
            'status_set'       => [],
            'bukti_pembayaran' => $r['bukti_pembayaran'],
        ];
    }
    $pesanan[$kode]['nama_alat'][] = $r['nama_alat'] . ' (x' . (int) $r['jumlah'] . ')';
    $pesanan[$kode]['tanggal_mulai']   = min($pesanan[$kode]['tanggal_mulai'], $r['tanggal_mulai']);
    $pesanan[$kode]['tanggal_selesai'] = max($pesanan[$kode]['tanggal_selesai'], $r['tanggal_selesai']);
    $pesanan[$kode]['total'] += (int) $r['total_biaya'];
    $pesanan[$kode]['status_set'][$r['status']] = true;
    if (empty($pesanan[$kode]['bukti_pembayaran']) && !empty($r['bukti_pembayaran'])) {
        $pesanan[$kode]['bukti_pembayaran'] = $r['bukti_pembayaran'];
    }
}

require_once 'includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-head">
            <p>Riwayat reservasi kamu</p>
            <h2>Pesanan Saya</h2>
        </div>

        <?php if (empty($pesanan)): ?>
            <div class="flash flash-info">Kamu belum punya pesanan. Yuk mulai sewa alat dari <a href="katalog.php" style="text-decoration:underline;">katalog</a>.</div>
        <?php else: ?>
            <div class="tabel-wrap">
                <table>
                    <thead>
                        <tr><th>Kode Booking</th><th>Nama Alat</th><th>Tanggal</th><th>Total Biaya</th><th>Bukti Bayar</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pesanan as $p): ?>
                            <?php
                                $status_list = array_keys($p['status_set']);
                                $status_tunggal = count($status_list) === 1 ? $status_list[0] : null;
                            ?>
                            <tr>
                                <td><?= bersihkan($p['kode']) ?></td>
                                <td><?= bersihkan(implode(', ', $p['nama_alat'])) ?></td>
                                <td><?= date('d/m/Y', strtotime($p['tanggal_mulai'])) ?> - <?= date('d/m/Y', strtotime($p['tanggal_selesai'])) ?></td>
                                <td><?= formatRupiah($p['total']) ?></td>
                                <td>
                                    <?php if (!empty($p['bukti_pembayaran'])): ?>
                                        <img src="assets/img/bukti/<?= bersihkan($p['bukti_pembayaran']) ?>" alt="Bukti pembayaran <?= bersihkan($p['kode']) ?>"
                                             style="width:48px; height:48px; object-fit:cover; border:2px solid var(--tinta); border-radius:6px; cursor:pointer;"
                                             onclick="bukaBukti('assets/img/bukti/<?= bersihkan($p['bukti_pembayaran']) ?>', '<?= bersihkan($p['kode']) ?>')">
                                    <?php else: ?>
                                        <span style="color:var(--merah-tolak); font-size:0.78rem; font-weight:700;">Belum ada</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($status_tunggal): ?>
                                        <span class="status-pill status-<?= $status_tunggal ?>"><?= ucfirst($status_tunggal) ?></span>
                                        <?php if ($status_tunggal === 'disetujui'): ?>
                                            <div class="catatan-ambil">📍 Silakan ambil sewaan anda.</div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="status-pill status-campuran">Beragam</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<div class="lightbox-overlay" id="lightboxBukti" onclick="tutupBukti()">
    <div class="lightbox-content" onclick="event.stopPropagation()">
        <div class="flex-between" style="margin-bottom:10px;">
            <strong id="lightboxBuktiJudul">Bukti Pembayaran</strong>
            <button type="button" class="btn btn-sm btn-dark" onclick="tutupBukti()">Tutup</button>
        </div>
        <img id="lightboxBuktiImg" src="" alt="Bukti Pembayaran">
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
