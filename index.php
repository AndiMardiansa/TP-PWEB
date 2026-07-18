<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
requireLogin();

$base_url = '';
$halaman_aktif = 'beranda';
$judul_halaman = 'Beranda';

// Ambil 4 alat unggulan (stok terbanyak & tersedia)
$stmt = $pdo->query(
    "SELECT a.*, k.nama_kategori FROM alat a
     LEFT JOIN kategori k ON k.id = a.kategori_id
     WHERE a.status = 'tersedia'
     ORDER BY a.stok ASC LIMIT 4"
);
$unggulan = $stmt->fetchAll();

// Ambil daftar kategori untuk shortcut
$kategori_list = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();

require_once 'includes/header.php';
?>

<header class="hero">
    <div class="container">
        <div class="hero-copy">
            <div class="hero-eyebrow">Basecamp digital kampus</div>
            <h1>Sewa alat, bukan beli sekali pakai.</h1>
            <p class="lead">TrekKit menghubungkan mahasiswa yang butuh alat camping untuk satu perjalanan, dengan katalog lengkap yang siap diambil kapan saja. Cek ketersediaan, hitung biaya, dan pesan dalam hitungan menit.</p>
            <div class="flex" style="margin-top: 24px; gap: 14px;">
                <a href="katalog.php" class="btn btn-primary">Lihat Katalog</a>
                <a href="status-pesanan.php" class="btn btn-outline">Lihat Pesanan Saya</a>
            </div>
        </div>
        <div class="hero-visual">
            <svg viewBox="0 0 400 300" preserveAspectRatio="xMidYMax slice">
                <!-- matahari -->
                <circle cx="315" cy="65" r="32" fill="#F4B740" stroke="#1A1A16" stroke-width="4"/>
                <!-- pohon pinus kiri -->
                <polygon points="35,300 35,230 15,230 40,190 20,190 45,150 70,190 50,190 75,230 55,230 55,300" fill="#1B4332" stroke="#1A1A16" stroke-width="3.5" stroke-linejoin="round"/>
                <!-- gunung belakang -->
                <polygon points="-10,300 90,150 170,260 230,130 410,300" fill="#2F9142" stroke="#1A1A16" stroke-width="4" stroke-linejoin="round"/>
                <!-- gunung depan + salju -->
                <polygon points="60,300 165,175 270,300" fill="#1B4332" stroke="#1A1A16" stroke-width="4" stroke-linejoin="round"/>
                <polygon points="150,200 165,175 180,200 168,193 162,193" fill="#FFF6E8" stroke="#1A1A16" stroke-width="3" stroke-linejoin="round"/>
                <!-- tenda -->
                <polygon points="185,300 235,225 285,300" fill="#F2542D" stroke="#1A1A16" stroke-width="4" stroke-linejoin="round"/>
                <polygon points="235,225 220,300 250,300" fill="#C93F1E" stroke="#1A1A16" stroke-width="3" stroke-linejoin="round"/>
                <!-- pohon pinus kanan -->
                <polygon points="345,300 345,250 330,250 350,220 335,220 355,190 375,220 360,220 380,250 365,250 365,300" fill="#2F9142" stroke="#1A1A16" stroke-width="3.5" stroke-linejoin="round"/>
            </svg>
            <span class="tag">Perjalanan minggu ini: 12 tenda keluar</span>
        </div>
    </div>
</header>

<section class="section">
    <div class="container">
        <div class="section-head">
            <p>Jelajahi berdasarkan kebutuhan</p>
            <h2>Kategori Alat</h2>
        </div>
        <div class="grid-katalog">
            <?php foreach ($kategori_list as $k): ?>
                <a href="katalog.php?kategori=<?= $k['id'] ?>" class="card-alat" style="align-items:center; text-align:center; padding: 28px 12px;">
                    <h3 class="mt-0 mb-0"><?= bersihkan($k['nama_kategori']) ?></h3>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<div class="trail-divider"><span>Alat unggulan</span></div>

<section class="section section-alt">
    <div class="container">
        <div class="section-head">
            <p>Paling banyak tersedia minggu ini</p>
            <h2>Rekomendasi Alat</h2>
        </div>
        <div class="grid-katalog">
            <?php foreach ($unggulan as $a): ?>
                <div class="card-alat">
                    <div class="foto">
                        <img src="assets/img/alat/<?= bersihkan($a['foto']) ?>" alt="<?= bersihkan($a['nama_alat']) ?>" loading="lazy">
                        <span class="kategori-tag"><?= bersihkan($a['nama_kategori'] ?? 'Umum') ?></span>
                    </div>
                    <div class="isi">
                        <h3><?= bersihkan($a['nama_alat']) ?></h3>
                        <p class="deskripsi"><?= bersihkan(mb_strimwidth($a['deskripsi'], 0, 80, '...')) ?></p>
                        <div class="harga"><?= formatRupiah($a['harga_per_hari']) ?> / hari</div>
                        <a href="detail-alat.php?id=<?= $a['id'] ?>" class="btn btn-dark btn-block">Lihat Detail</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
