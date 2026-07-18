<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
requireLogin();

$base_url = '';
$halaman_aktif = 'katalog';
$judul_halaman = 'Katalog Alat';

$kategori_list = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();

$kategori_dipilih = isset($_GET['kategori']) ? (int) $_GET['kategori'] : 0;
$kata_kunci = isset($_GET['q']) ? trim($_GET['q']) : ''; //

$sql = "SELECT a.*, k.nama_kategori FROM alat a LEFT JOIN kategori k ON k.id = a.kategori_id WHERE 1=1";
$params = [];

if ($kategori_dipilih > 0) {
    $sql .= " AND a.kategori_id = ?";
    $params[] = $kategori_dipilih;
}
if ($kata_kunci !== '') {
    $sql .= " AND a.nama_alat LIKE ?";
    $params[] = '%' . $kata_kunci . '%';
}
$sql .= " ORDER BY a.nama_alat ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$daftar_alat = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-head">
            <p>Semua perlengkapan</p>
            <h2>Katalog Alat Camping</h2>
        </div>

        <div class="layout-katalog">
            <aside class="filter-box">
                <h4>Cari Alat</h4>
                <form method="get" style="margin-bottom: 20px;">
                    <?php if ($kategori_dipilih > 0): ?>
                        <input type="hidden" name="kategori" value="<?= $kategori_dipilih ?>">
                    <?php endif; ?>
                    <div class="form-group mb-0">
                        <input type="text" name="q" placeholder="Nama alat..." value="<?= bersihkan($kata_kunci) ?>">
                    </div>
                </form>

                <h4>Kategori</h4>
                <label class="<?= $kategori_dipilih === 0 ? 'aktif' : '' ?>">
                    <a href="katalog.php<?= $kata_kunci ? '?q=' . urlencode($kata_kunci) : '' ?>">Semua Kategori</a>
                </label>
                <?php foreach ($kategori_list as $k): ?>
                    <label class="<?= $kategori_dipilih === (int) $k['id'] ? 'aktif' : '' ?>">
                        <a href="katalog.php?kategori=<?= $k['id'] ?><?= $kata_kunci ? '&q=' . urlencode($kata_kunci) : '' ?>">
                            <?= bersihkan($k['nama_kategori']) ?>
                        </a>
                    </label>
                <?php endforeach; ?>
            </aside>

            <div>
                <?php if (empty($daftar_alat)): ?>
                    <p>Tidak ada alat yang cocok dengan pencarian kamu.</p>
                <?php else: ?>
                    <div class="grid-katalog">
                        <?php foreach ($daftar_alat as $a): ?>
                            <div class="card-alat">
                                <div class="foto">
                                    <img src="assets/img/alat/<?= bersihkan($a['foto']) ?>" alt="<?= bersihkan($a['nama_alat']) ?>" loading="lazy">
                                    <span class="kategori-tag"><?= bersihkan($a['nama_kategori'] ?? 'Umum') ?></span>
                                </div>
                                <div class="isi">
                                    <h3><?= bersihkan($a['nama_alat']) ?></h3>
                                    <p class="deskripsi"><?= bersihkan(mb_strimwidth($a['deskripsi'], 0, 80, '...')) ?></p>
                                    <div class="harga"><?= formatRupiah($a['harga_per_hari']) ?> / hari</div>
                                    <span class="stok-badge <?= $a['status'] === 'tersedia' && $a['stok'] > 0 ? 'stok-tersedia' : 'stok-habis' ?>">
                                        <?= $a['status'] === 'tersedia' && $a['stok'] > 0 ? 'Tersedia' : 'Tidak Tersedia' ?>
                                    </span>
                                    <a href="detail-alat.php?id=<?= $a['id'] ?>" class="btn btn-dark btn-block" style="margin-top:12px;">Lihat Detail</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
