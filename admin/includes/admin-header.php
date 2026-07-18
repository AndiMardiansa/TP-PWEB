<?php
// File yang meng-include ini wajib sudah requireAdmin() dan set $admin_halaman + $judul_halaman
$admin_halaman = $admin_halaman ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= bersihkan($judul_halaman ?? 'Admin') ?> — TrekKit Admin</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="admin-shell">
    <aside class="admin-sidebar">
        <div class="brand">
            <svg class="kompas-icon" width="26" height="26" viewBox="0 0 28 28" xmlns="http://www.w3.org/2000/svg">
                <circle cx="14" cy="14" r="10" fill="#F4B740" stroke="#1A1A16" stroke-width="2.5"/>
                <line x1="14" y1="1" x2="14" y2="5" stroke="#1A1A16" stroke-width="2.5" stroke-linecap="round"/>
                <line x1="14" y1="23" x2="14" y2="27" stroke="#1A1A16" stroke-width="2.5" stroke-linecap="round"/>
                <line x1="27" y1="14" x2="23" y2="14" stroke="#1A1A16" stroke-width="2.5" stroke-linecap="round"/>
                <line x1="5" y1="14" x2="1" y2="14" stroke="#1A1A16" stroke-width="2.5" stroke-linecap="round"/>
            </svg>
            Trek<span>Kit</span>
        </div>
        <small style="display:block; padding: 0 24px 16px; font-family: var(--font-teks); font-size:0.7rem; text-transform:none; letter-spacing:0; opacity:0.7;">Panel Admin</small>
        <a href="dashboard.php" class="<?= $admin_halaman === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
        <a href="kelola-pesanan.php" class="<?= $admin_halaman === 'pesanan' ? 'active' : '' ?>">Kelola Pesanan</a>
        <a href="kelola-alat.php" class="<?= $admin_halaman === 'alat' ? 'active' : '' ?>">Kelola Alat</a>
        <a href="../logout.php">Keluar</a>
    </aside>
    <main class="admin-content">
