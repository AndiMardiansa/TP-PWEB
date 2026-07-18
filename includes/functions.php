<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Bersihkan input string dari user
 */
function bersihkan($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Format angka menjadi format Rupiah
 */
function formatRupiah($angka) {
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

/**
 * Hitung selisih hari antara dua tanggal (minimal 1 hari)
 */
function hitungJumlahHari($tanggal_mulai, $tanggal_selesai) {
    $mulai   = new DateTime($tanggal_mulai);
    $selesai = new DateTime($tanggal_selesai);
    $selisih = $mulai->diff($selesai)->days;
    return $selisih < 1 ? 1 : $selisih;
}

/**
 * Buat kode booking unik, contoh: CMP-8F3K2A
 */
function buatKodeBooking() {
    return 'CMP-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
}

/**
 * Cek apakah stok alat cukup untuk jumlah yang diminta.
 * Kolom stok pada tabel alat sekarang langsung berkurang saat pesanan dibuat
 * (lihat checkout.php) dan dikembalikan saat pesanan ditolak/selesai
 * (lihat admin/kelola-pesanan.php), jadi nilainya sudah mencerminkan sisa unit
 * yang benar-benar tersedia saat ini.
 */
function cekKetersediaan(PDO $pdo, $alat_id, $tanggal_mulai, $tanggal_selesai, $jumlah_diminta) {
    $stmt = $pdo->prepare('SELECT stok FROM alat WHERE id = ?');
    $stmt->execute([$alat_id]);
    $alat = $stmt->fetch();
    if (!$alat) return false;

    $sisa = (int) $alat['stok'];
    return $sisa >= $jumlah_diminta ? $sisa : false;
}

/**
 * Redirect helper (mendukung pola Post-Redirect-Get)
 */
function redirect($lokasi) {
    header('Location: ' . $lokasi);
    exit;
}

/**
 * Set pesan flash (disimpan di session, ditampilkan sekali lalu dihapus)
 */
function setFlash($tipe, $pesan) {
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function tampilkanFlash() {
    if (!empty($_SESSION['flash'])) {
        $tipe  = $_SESSION['flash']['tipe'];
        $pesan = $_SESSION['flash']['pesan'];
        unset($_SESSION['flash']);
        echo "<div class='flash flash-{$tipe}'>{$pesan}</div>";
    }
}

/**
 * Hitung total unit alat yang ada di keranjang milik seorang pengguna (untuk badge navbar)
 */
function hitungItemKeranjang(PDO $pdo, $pengguna_id) {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(jumlah), 0) AS total FROM keranjang WHERE pengguna_id = ?");
    $stmt->execute([$pengguna_id]);
    return (int) $stmt->fetch()['total'];
}

/**
 * Proteksi halaman yang wajib login (role apa saja: user/admin).
 * $lokasi_login disesuaikan tergantung kedalaman folder file yang memanggil.
 */
function requireLogin($lokasi_login = 'login.php') {
    if (empty($_SESSION['user_id'])) {
        redirect($lokasi_login);
    }
}

/**
 * Proteksi halaman admin — wajib login DAN role-nya admin.
 */
function requireAdmin($lokasi_login = '../login.php') {
    if (empty($_SESSION['user_id'])) {
        redirect($lokasi_login);
    }
    if (($_SESSION['user_role'] ?? '') !== 'admin') {
        // Login tapi bukan admin -> lempar ke beranda, bukan ke form login
        redirect('../index.php');
    }
}
