<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
requireAdmin();

$admin_halaman = 'pesanan';
$judul_halaman = 'Kelola Pesanan';

// ---------- Update status (berlaku untuk semua item dalam satu kode booking) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'], $_POST['status_baru'])) {
    $ids          = array_map('intval', (array) $_POST['id']);
    $status_baru  = $_POST['status_baru'];
    $status_valid = ['menunggu', 'disetujui', 'ditolak', 'selesai'];

    if (in_array($status_baru, $status_valid, true) && !empty($ids)) {
        $pdo->beginTransaction();
        try {
            $placeholder = implode(',', array_fill(0, count($ids), '?'));

            // Ambil status lama tiap baris dulu, supaya stok cuma dikembalikan
            // sekali dan tidak salah hitung kalau statusnya ternyata sudah sama.
            $stmt = $pdo->prepare("SELECT id, alat_id, jumlah, status FROM reservasi WHERE id IN ($placeholder)");
            $stmt->execute($ids);
            $baris = $stmt->fetchAll();

            $stmtStok = $pdo->prepare("UPDATE alat SET stok = stok + ? WHERE id = ?");

            foreach ($baris as $r) {
                // Ditolak (dari menunggu) atau ditandai selesai (barang dikembalikan
                // setelah disetujui) -> stok yang tadi dikurangi saat checkout dikembalikan.
                $perluKembalikanStok =
                    ($status_baru === 'ditolak' && $r['status'] === 'menunggu') ||
                    ($status_baru === 'selesai' && $r['status'] === 'disetujui');

                if ($perluKembalikanStok) {
                    $stmtStok->execute([$r['jumlah'], $r['alat_id']]);
                }
            }

            $stmt = $pdo->prepare("UPDATE reservasi SET status = ? WHERE id IN ($placeholder)");
            $stmt->execute([$status_baru, ...$ids]);

            $pdo->commit();
            setFlash('sukses', 'Status pesanan berhasil diperbarui.');
        } catch (Exception $e) {
            $pdo->rollBack();
            setFlash('gagal', 'Terjadi kesalahan saat memperbarui status pesanan.');
        }
    }
    redirect('kelola-pesanan.php' . (!empty($_GET['status']) ? '?status=' . urlencode($_GET['status']) : ''));
}

// ---------- Filter ----------
$filter_status = $_GET['status'] ?? '';
$sql = "SELECT r.*, a.nama_alat FROM reservasi r JOIN alat a ON a.id = r.alat_id";
$params = [];
if (in_array($filter_status, ['menunggu', 'disetujui', 'ditolak', 'selesai'], true)) {
    $sql .= " WHERE r.status = ?";
    $params[] = $filter_status;
}
$sql .= " ORDER BY r.created_at DESC, r.kode_booking";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$baris_mentah = $stmt->fetchAll();

// ---------- Kelompokkan per kode_booking ----------
$daftar_pesanan = [];
foreach ($baris_mentah as $r) {
    $kode = $r['kode_booking'];

    if (!isset($daftar_pesanan[$kode])) {
        $daftar_pesanan[$kode] = [
            'kode'             => $kode,
            'nama_penyewa'     => $r['nama_penyewa'],
            'no_hp'            => $r['no_hp'],
            'bukti_pembayaran' => $r['bukti_pembayaran'],
            'total_keseluruhan'=> 0,
            'ids'              => [],
            'status_set'       => [],
            'items'            => [],
        ];
    }

    $daftar_pesanan[$kode]['total_keseluruhan'] += (float) $r['total_biaya'];
    $daftar_pesanan[$kode]['ids'][]        = $r['id'];
    $daftar_pesanan[$kode]['status_set'][$r['status']] = true;
    if (empty($daftar_pesanan[$kode]['bukti_pembayaran']) && !empty($r['bukti_pembayaran'])) {
        $daftar_pesanan[$kode]['bukti_pembayaran'] = $r['bukti_pembayaran'];
    }
    $daftar_pesanan[$kode]['items'][] = [
        'nama_alat'       => $r['nama_alat'],
        'jumlah'          => $r['jumlah'],
        'tanggal_mulai'   => $r['tanggal_mulai'],
        'tanggal_selesai' => $r['tanggal_selesai'],
    ];
}

// status gabungan: satu status kalau semua item sama, atau "campuran" kalau beda
foreach ($daftar_pesanan as $kode => &$p) {
    $status_unik = array_keys($p['status_set']);
    $p['status_gabungan'] = count($status_unik) === 1 ? $status_unik[0] : 'campuran';
}
unset($p);

require_once 'includes/admin-header.php';
?>

<?php tampilkanFlash(); ?>

<div class="admin-topbar">
    <h2 class="mb-0">Kelola Pesanan</h2>
</div>

<div class="flex" style="margin-bottom:20px; gap:8px;">
    <a href="kelola-pesanan.php" class="btn btn-sm <?= $filter_status === '' ? 'btn-primary' : 'btn-dark' ?>">Semua</a>
    <a href="kelola-pesanan.php?status=menunggu" class="btn btn-sm <?= $filter_status === 'menunggu' ? 'btn-primary' : 'btn-dark' ?>">Menunggu</a>
    <a href="kelola-pesanan.php?status=disetujui" class="btn btn-sm <?= $filter_status === 'disetujui' ? 'btn-primary' : 'btn-dark' ?>">Disetujui</a>
    <a href="kelola-pesanan.php?status=ditolak" class="btn btn-sm <?= $filter_status === 'ditolak' ? 'btn-primary' : 'btn-dark' ?>">Ditolak</a>
    <a href="kelola-pesanan.php?status=selesai" class="btn btn-sm <?= $filter_status === 'selesai' ? 'btn-primary' : 'btn-dark' ?>">Selesai</a>
</div>

<div class="tabel-wrap">
    <table>
        <thead>
            <tr>
                <th>Kode</th><th>Penyewa</th><th>Alat Disewa</th><th>Total</th><th>Bukti Bayar</th><th>Status</th><th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($daftar_pesanan)): ?>
                <tr><td colspan="7">Tidak ada pesanan.</td></tr>
            <?php else: foreach ($daftar_pesanan as $p): ?>
                <tr>
                    <td><?= bersihkan($p['kode']) ?></td>
                    <td>
                        <?= bersihkan($p['nama_penyewa']) ?><br>
                        <small style="color:var(--hijau-lumut);"><?= bersihkan($p['no_hp']) ?></small>
                    </td>
                    <td>
                        <ul style="margin:0; padding-left:18px;">
                            <?php foreach ($p['items'] as $it): ?>
                                <li style="margin-bottom:4px;">
                                    <?= bersihkan($it['nama_alat']) ?> <strong>&times;<?= (int) $it['jumlah'] ?></strong>
                                    <br><small style="color:var(--hijau-lumut);">
                                        <?= date('d/m/Y', strtotime($it['tanggal_mulai'])) ?> - <?= date('d/m/Y', strtotime($it['tanggal_selesai'])) ?>
                                    </small>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </td>
                    <td><?= formatRupiah($p['total_keseluruhan']) ?></td>
                    <td>
                        <?php if (!empty($p['bukti_pembayaran'])): ?>
                            <img src="../assets/img/bukti/<?= bersihkan($p['bukti_pembayaran']) ?>" alt="Bukti pembayaran <?= bersihkan($p['kode']) ?>"
                                 style="width:48px; height:48px; object-fit:cover; border:2px solid var(--tinta); border-radius:6px; cursor:pointer;"
                                 onclick="bukaBukti('../assets/img/bukti/<?= bersihkan($p['bukti_pembayaran']) ?>', '<?= bersihkan($p['kode']) ?>')">
                        <?php else: ?>
                            <span style="color:var(--merah-tolak); font-size:0.78rem; font-weight:700;">Belum ada</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="status-pill status-<?= $p['status_gabungan'] ?>"><?= ucfirst($p['status_gabungan']) ?></span></td>
                    <td>
                        <form method="post" style="display:flex; gap:6px; flex-wrap:wrap;">
                            <?php foreach ($p['ids'] as $id): ?>
                                <input type="hidden" name="id[]" value="<?= $id ?>">
                            <?php endforeach; ?>
                            <?php if ($p['status_gabungan'] === 'menunggu'): ?>
                                <button type="submit" name="status_baru" value="disetujui" class="btn btn-sm btn-primary">Setujui</button>
                                <button type="submit" name="status_baru" value="ditolak" class="btn btn-sm btn-danger">Tolak</button>
                            <?php elseif ($p['status_gabungan'] === 'disetujui'): ?>
                                <button type="submit" name="status_baru" value="selesai" class="btn btn-sm btn-dark">Tandai Selesai</button>
                            <?php else: ?>
                                <span style="color:var(--hijau-lumut); font-size:0.85rem;">—</span>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<div class="lightbox-overlay" id="lightboxBukti" onclick="tutupBukti()">
    <div class="lightbox-content" onclick="event.stopPropagation()">
        <div class="flex-between" style="margin-bottom:10px;">
            <strong id="lightboxBuktiJudul">Bukti Pembayaran</strong>
            <button type="button" class="btn btn-sm btn-dark" onclick="tutupBukti()">Tutup</button>
        </div>
        <img id="lightboxBuktiImg" src="" alt="Bukti Pembayaran">
    </div>
</div>

<?php require_once 'includes/admin-footer.php'; ?>
