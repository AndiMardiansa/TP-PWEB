<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
requireLogin();

$base_url = '';
$halaman_aktif = 'katalog';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare(
    "SELECT a.*, k.nama_kategori FROM alat a
     LEFT JOIN kategori k ON k.id = a.kategori_id
     WHERE a.id = ?"
);
$stmt->execute([$id]);
$alat = $stmt->fetch();

if (!$alat) {
    http_response_code(404);
    require_once 'includes/header.php';
    echo "<div class='section container'><h2>Alat tidak ditemukan</h2><a href='katalog.php' class='btn btn-dark'>Kembali ke Katalog</a></div>";
    require_once 'includes/footer.php';
    exit;
}

$judul_halaman = $alat['nama_alat'];
require_once 'includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="detail-grid">
            <div>
                <div class="foto foto-detail">
                    <img src="assets/img/alat/<?= bersihkan($alat['foto']) ?>" alt="<?= bersihkan($alat['nama_alat']) ?>" loading="lazy">
                </div>
                <div class="trail-divider"><span>Detail alat</span></div>
                <h1><?= bersihkan($alat['nama_alat']) ?></h1>
                <span class="stok-badge <?= $alat['status'] === 'tersedia' && $alat['stok'] > 0 ? 'stok-tersedia' : 'stok-habis' ?>">
                    <?= $alat['status'] === 'tersedia' && $alat['stok'] > 0 ? 'Tersedia · ' . (int) $alat['stok'] . ' unit' : 'Tidak Tersedia' ?>
                </span>
                <p style="margin-top: 16px;"><?= nl2br(bersihkan($alat['deskripsi'])) ?></p>
                <div class="harga" style="font-size: 1.4rem;"><?= formatRupiah($alat['harga_per_hari']) ?> / hari</div>
            </div>

            <div class="form-box">
                <h3>Cek Ketersediaan & Estimasi Biaya</h3>
                <form id="form-cek" action="keranjang.php?aksi=tambah" method="post">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="alat_id" value="<?= $alat['id'] ?>">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="tanggal_mulai">Tanggal Mulai</label>
                            <input type="date" id="tanggal_mulai" name="tanggal_mulai" required min="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="form-group">
                            <label for="tanggal_selesai">Tanggal Selesai</label>
                            <input type="date" id="tanggal_selesai" name="tanggal_selesai" required min="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="jumlah">Jumlah Unit</label>
                        <input type="number" id="jumlah" name="jumlah" min="1" max="<?= (int) $alat['stok'] ?>" value="1" required>
                        <div class="form-hint">Maksimal <?= (int) $alat['stok'] ?> unit tersedia.</div>
                    </div>

                    <div class="ringkasan-biaya">
                        <div class="baris"><span>Harga per hari</span><span><?= formatRupiah($alat['harga_per_hari']) ?></span></div>
                        <div class="baris"><span>Jumlah hari</span><span id="out-hari">0</span></div>
                        <div class="baris"><span>Jumlah unit</span><span id="out-unit">1</span></div>
                        <div class="baris total"><span>Estimasi Total</span><span id="out-total">Rp 0</span></div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block" style="margin-top:18px;" <?= ($alat['status'] !== 'tersedia' || $alat['stok'] < 1) ? 'disabled' : '' ?>>
                        Tambah ke Keranjang
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>

<script>
(function () {
    var hargaPerHari = <?= (int) $alat['harga_per_hari'] ?>;
    var inputMulai   = document.getElementById('tanggal_mulai');
    var inputSelesai = document.getElementById('tanggal_selesai');
    var inputJumlah  = document.getElementById('jumlah');
    var outHari      = document.getElementById('out-hari');
    var outUnit      = document.getElementById('out-unit');
    var outTotal     = document.getElementById('out-total');

    function formatRupiah(angka) {
        return 'Rp ' + angka.toLocaleString('id-ID');
    }

    function hitung() {
        var mulai = new Date(inputMulai.value);
        var selesai = new Date(inputSelesai.value);
        var jumlah = parseInt(inputJumlah.value, 10) || 1;
        var hari = Math.round((selesai - mulai) / (1000 * 60 * 60 * 24));
        if (isNaN(hari) || hari < 1) hari = 0;

        outHari.textContent = hari;
        outUnit.textContent = jumlah;
        outTotal.textContent = formatRupiah(hari * jumlah * hargaPerHari);
    }

    inputMulai.addEventListener('change', function () {
        // pastikan tanggal selesai tidak sebelum tanggal mulai
        inputSelesai.min = inputMulai.value;
        hitung();
    });
    inputSelesai.addEventListener('change', hitung);
    inputJumlah.addEventListener('input', hitung);
})();
</script>

<?php require_once 'includes/footer.php'; ?>
