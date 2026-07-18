<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
requireAdmin();

$admin_halaman = 'dashboard';
$judul_halaman = 'Dashboard';

$jumlah_alat_tersedia = $pdo->query("SELECT COUNT(*) c FROM alat WHERE status = 'tersedia' AND stok > 0")->fetch()['c'];
$pemesanan_aktif      = $pdo->query("SELECT COUNT(*) c FROM reservasi WHERE status IN ('menunggu','disetujui')")->fetch()['c'];
$menunggu_review      = $pdo->query("SELECT COUNT(*) c FROM reservasi WHERE status = 'menunggu'")->fetch()['c'];
$total_pendapatan     = $pdo->query("SELECT COALESCE(SUM(total_biaya),0) t FROM reservasi WHERE status IN ('disetujui','selesai')")->fetch()['t'];

$baris_terbaru = $pdo->query(
    "SELECT r.*, a.nama_alat FROM reservasi r
     JOIN alat a ON a.id = r.alat_id
     ORDER BY r.created_at DESC, r.kode_booking LIMIT 40"
)->fetchAll();

// ---------- Kelompokkan per kode_booking, ambil 8 pesanan terbaru ----------
$reservasi_terbaru = [];
foreach ($baris_terbaru as $r) {
    $kode = $r['kode_booking'];
    if (!isset($reservasi_terbaru[$kode])) {
        $reservasi_terbaru[$kode] = [
            'kode'              => $kode,
            'nama_penyewa'      => $r['nama_penyewa'],
            'total_keseluruhan' => 0,
            'status_set'        => [],
            'items'             => [],
        ];
    }
    $reservasi_terbaru[$kode]['total_keseluruhan'] += (float) $r['total_biaya'];
    $reservasi_terbaru[$kode]['status_set'][$r['status']] = true;
    $reservasi_terbaru[$kode]['items'][] = [
        'nama_alat'       => $r['nama_alat'],
        'jumlah'          => $r['jumlah'],
        'tanggal_mulai'   => $r['tanggal_mulai'],
        'tanggal_selesai' => $r['tanggal_selesai'],
    ];
}
foreach ($reservasi_terbaru as $kode => &$p) {
    $status_unik = array_keys($p['status_set']);
    $p['status_gabungan'] = count($status_unik) === 1 ? $status_unik[0] : 'campuran';
}
unset($p);
$reservasi_terbaru = array_slice($reservasi_terbaru, 0, 8, true);

require_once 'includes/admin-header.php';
?>

<div class="admin-topbar">
    <div>
        <h2 class="mb-0">Dashboard</h2>
        <p class="mt-0" style="color:var(--hijau-lumut);">Halo, <?= bersihkan($_SESSION['user_nama'] ?? 'Admin') ?> 👋</p>
    </div>
</div>

<div class="grid-stat">
    <div class="stat-card">
        <div class="angka"><?= $jumlah_alat_tersedia ?></div>
        <div class="label">Alat Tersedia</div>
    </div>
    <div class="stat-card">
        <div class="angka"><?= $pemesanan_aktif ?></div>
        <div class="label">Pemesanan Aktif</div>
    </div>
    <div class="stat-card">
        <div class="angka"><?= $menunggu_review ?></div>
        <div class="label">Menunggu Review</div>
    </div>
    <div class="stat-card">
        <div class="angka" style="font-size:1.5rem;"><?= formatRupiah($total_pendapatan) ?></div>
        <div class="label">Total Pendapatan</div>
    </div>
</div>

<h3>Reservasi Terbaru</h3>
<div class="tabel-wrap">
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Penyewa</th>
                <th>Alat</th>
                <th>Tanggal</th>
                <th>Total</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($reservasi_terbaru)): ?>
                <tr><td colspan="6">Belum ada reservasi.</td></tr>
            <?php else: foreach ($reservasi_terbaru as $p): ?>
                <tr>
                    <td><?= bersihkan($p['kode']) ?></td>
                    <td><?= bersihkan($p['nama_penyewa']) ?></td>
                    <td>
                        <ul style="margin:0; padding-left:18px;">
                            <?php foreach ($p['items'] as $it): ?>
                                <li><?= bersihkan($it['nama_alat']) ?> &times;<?= (int) $it['jumlah'] ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </td>
                    <td>
                        <?php foreach ($p['items'] as $it): ?>
                            <div style="white-space:nowrap;"><?= date('d/m/Y', strtotime($it['tanggal_mulai'])) ?> - <?= date('d/m/Y', strtotime($it['tanggal_selesai'])) ?></div>
                        <?php endforeach; ?>
                    </td>
                    <td><?= formatRupiah($p['total_keseluruhan']) ?></td>
                    <td><span class="status-pill status-<?= $p['status_gabungan'] ?>"><?= ucfirst($p['status_gabungan']) ?></span></td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/admin-footer.php'; ?>
