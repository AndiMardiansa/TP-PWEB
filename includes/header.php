<?php
// Halaman yang meng-include header ini harus sudah require includes/functions.php sebelumnya
$halaman_aktif = $halaman_aktif ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($judul_halaman) ? bersihkan($judul_halaman) . ' — TrekKit' : 'TrekKit — Sewa Alat Camping' ?></title>
<link rel="stylesheet" href="<?= $base_url ?? '' ?>assets/css/style.css">
</head>
<body>

<nav class="navbar">
    <div class="container">
        <a href="<?= $base_url ?? '' ?>index.php" class="brand">
            <svg class="kompas-icon" width="28" height="28" viewBox="0 0 28 28" xmlns="http://www.w3.org/2000/svg">
                <circle cx="14" cy="14" r="10" fill="#F4B740" stroke="#1A1A16" stroke-width="2.5"/>
                <line x1="14" y1="1" x2="14" y2="5" stroke="#1A1A16" stroke-width="2.5" stroke-linecap="round"/>
                <line x1="14" y1="23" x2="14" y2="27" stroke="#1A1A16" stroke-width="2.5" stroke-linecap="round"/>
                <line x1="27" y1="14" x2="23" y2="14" stroke="#1A1A16" stroke-width="2.5" stroke-linecap="round"/>
                <line x1="5" y1="14" x2="1" y2="14" stroke="#1A1A16" stroke-width="2.5" stroke-linecap="round"/>
            </svg>
            Trek<span>Kit</span>
        </a>

        <button type="button" class="nav-toggle" id="navToggle" aria-label="Buka menu" aria-expanded="false" aria-controls="navCollapse">
            <span></span><span></span><span></span>
        </button>

        <div class="nav-collapse" id="navCollapse">
            <ul class="nav-links">
                <li><a href="<?= $base_url ?? '' ?>index.php" class="<?= $halaman_aktif === 'beranda' ? 'active' : '' ?>">Beranda</a></li>
                <li><a href="<?= $base_url ?? '' ?>katalog.php" class="<?= $halaman_aktif === 'katalog' ? 'active' : '' ?>">Katalog</a></li>
                <li><a href="<?= $base_url ?? '' ?>status-pesanan.php" class="<?= $halaman_aktif === 'status' ? 'active' : '' ?>">Pesanan Saya</a></li>
                <?php if (!empty($_SESSION['user_id']) && isset($pdo)): $jumlah_keranjang = hitungItemKeranjang($pdo, $_SESSION['user_id']); ?>
                    <li>
                        <a href="<?= $base_url ?? '' ?>keranjang.php" class="<?= $halaman_aktif === 'keranjang' ? 'active' : '' ?>">
                            Keranjang<?= $jumlah_keranjang > 0 ? ' (' . $jumlah_keranjang . ')' : '' ?>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
            <?php if (!empty($_SESSION['user_nama'])): ?>
                <div class="flex nav-user-info" style="gap:14px;">
                    <span style="font-weight:700; font-size:0.9rem;">Hai, <?= bersihkan($_SESSION['user_nama']) ?></span>
                    <a href="<?= $base_url ?? '' ?>logout.php" class="btn btn-outline btn-sm">Keluar</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</nav>

<main class="page-content">
