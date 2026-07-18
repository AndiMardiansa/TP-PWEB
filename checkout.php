<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
requireLogin();

$base_url = '';
$halaman_aktif = 'keranjang';
$judul_halaman = 'Checkout';

$errors = [];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

// Data akun yang sedang login, dipakai untuk pre-fill form
$stmt = $pdo->prepare("SELECT * FROM pengguna WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$akun = $stmt->fetch();

// Ambil isi keranjang
$stmt = $pdo->prepare(
    "SELECT k.*, a.nama_alat, a.harga_per_hari, a.status AS status_alat
     FROM keranjang k
     JOIN alat a ON a.id = k.alat_id
     WHERE k.pengguna_id = ?
     ORDER BY k.created_at ASC"
);
$stmt->execute([$_SESSION['user_id']]);
$item_keranjang = $stmt->fetchAll();

foreach ($item_keranjang as &$item) {
    $item['total_hari'] = hitungJumlahHari($item['tanggal_mulai'], $item['tanggal_selesai']);
    $item['subtotal']   = $item['total_hari'] * $item['jumlah'] * (int) $item['harga_per_hari'];
}
unset($item);

$grand_total = array_sum(array_column($item_keranjang, 'subtotal'));

// ---------- Proses submit (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $errors[] = 'Sesi form sudah kedaluwarsa, silakan coba lagi.';
    }
    if (empty($item_keranjang)) {
        $errors[] = 'Keranjang kamu kosong.';
    }

    $nama_penyewa = bersihkan($_POST['nama_penyewa'] ?? '');
    $no_hp        = bersihkan($_POST['no_hp'] ?? '');
    $email        = bersihkan($_POST['email'] ?? '');
    $catatan      = bersihkan($_POST['catatan'] ?? '');

    if ($nama_penyewa === '') $errors[] = 'Nama lengkap wajib diisi.';
    if (!preg_match('/^[0-9+\-\s]{9,15}$/', $no_hp)) $errors[] = 'Nomor HP tidak valid.';
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';

    // ---------- Validasi upload bukti pembayaran ----------
    $nama_file_bukti = null;
    $tipe_diizinkan  = ['image/jpeg', 'image/png', 'image/webp'];
    $ekstensi_map    = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    if (empty($_FILES['bukti_pembayaran']['name'])) {
        $errors[] = 'Bukti pembayaran wajib diunggah.';
    } elseif ($_FILES['bukti_pembayaran']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Gagal mengunggah bukti pembayaran. Silakan coba lagi.';
    } else {
        $berkas    = $_FILES['bukti_pembayaran'];
        $tipe_mime = mime_content_type($berkas['tmp_name']);

        if (!in_array($tipe_mime, $tipe_diizinkan, true)) {
            $errors[] = 'Format bukti pembayaran harus JPG, PNG, atau WEBP.';
        } elseif ($berkas['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Ukuran bukti pembayaran maksimal 2MB.';
        } else {
            $folder_tujuan = __DIR__ . '/assets/img/bukti/';

            if (!is_dir($folder_tujuan)) {
                @mkdir($folder_tujuan, 0755, true);
            }

            if (!is_dir($folder_tujuan)) {
                $errors[] = 'Folder assets/img/bukti/ belum ada dan gagal dibuat otomatis. Buat folder tersebut secara manual di dalam folder proyek, lalu pastikan izinnya (permission) bisa ditulis oleh server.';
            } elseif (!is_writable($folder_tujuan)) {
                $errors[] = 'Folder assets/img/bukti/ tidak bisa ditulis oleh server (masalah permission). Ubah permission folder tersebut menjadi writable, misalnya chmod 775, lalu coba lagi.';
            } else {
                $nama_file_bukti = 'bukti_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ekstensi_map[$tipe_mime];

                if (!move_uploaded_file($berkas['tmp_name'], $folder_tujuan . $nama_file_bukti)) {
                    $kesalahan_php = error_get_last();
                    $errors[] = 'Gagal menyimpan file bukti pembayaran. '
                        . (isset($kesalahan_php['message']) ? 'Rincian: ' . $kesalahan_php['message'] : 'Pastikan folder assets/img/bukti/ ada dan writable.');
                    $nama_file_bukti = null;
                }
            }
        }
    }

    // Validasi ulang ketersediaan tiap item (jaga-jaga stok berubah sejak dimasukkan ke keranjang)
    if (empty($errors)) {
        foreach ($item_keranjang as $item) {
            if ($item['status_alat'] !== 'tersedia') {
                $errors[] = $item['nama_alat'] . ' sedang tidak tersedia.';
                continue;
            }
            $sisa = cekKetersediaan($pdo, $item['alat_id'], $item['tanggal_mulai'], $item['tanggal_selesai'], $item['jumlah']);
            if ($sisa === false) {
                $errors[] = 'Stok ' . $item['nama_alat'] . ' tidak lagi mencukupi untuk tanggal yang dipilih.';
            }
        }
    }

    if (empty($errors)) {
        $kode = buatKodeBooking();

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "INSERT INTO reservasi
                 (kode_booking, pengguna_id, nama_penyewa, no_hp, email, alat_id, jumlah, tanggal_mulai, tanggal_selesai, total_hari, total_biaya, catatan, status, bukti_pembayaran)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu', ?)"
            );

            // Kurangi stok secara atomik: klausa "AND stok >= ?" mencegah stok
            // jadi minus kalau ada dua orang checkout alat yang sama bersamaan.
            $stmtStok = $pdo->prepare(
                "UPDATE alat SET stok = stok - ? WHERE id = ? AND stok >= ?"
            );

            foreach ($item_keranjang as $item) {
                $stmtStok->execute([$item['jumlah'], $item['alat_id'], $item['jumlah']]);
                if ($stmtStok->rowCount() === 0) {
                    throw new RuntimeException('Stok ' . $item['nama_alat'] . ' baru saja habis dipesan orang lain.');
                }

                $stmt->execute([
                    $kode, $_SESSION['user_id'], $nama_penyewa, $no_hp, $email ?: null,
                    $item['alat_id'], $item['jumlah'], $item['tanggal_mulai'], $item['tanggal_selesai'],
                    $item['total_hari'], $item['subtotal'], $catatan ?: null, $nama_file_bukti
                ]);
            }

            $stmt = $pdo->prepare("DELETE FROM keranjang WHERE pengguna_id = ?");
            $stmt->execute([$_SESSION['user_id']]);

            $pdo->commit();
        } catch (RuntimeException $e) {
            $pdo->rollBack();
            $errors[] = $e->getMessage();
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Terjadi kesalahan saat menyimpan reservasi. Silakan coba lagi.';
        }

        if (empty($errors)) {
            setFlash('sukses', 'Reservasi berhasil dibuat! Simpan kode booking kamu untuk mengecek status.');
            unset($_SESSION['csrf_token']);
            redirect('konfirmasi.php?kode=' . urlencode($kode));
        }
    }
}

require_once 'includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-head">
            <p>Satu langkah lagi</p>
            <h2>Checkout</h2>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="flash flash-gagal">
                <strong>Periksa kembali data kamu:</strong>
                <ul style="margin: 6px 0 0 18px;">
                    <?php foreach ($errors as $e): ?><li><?= bersihkan($e) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (empty($item_keranjang)): ?>
            <div class="flash flash-info">Keranjang kamu kosong. Silakan pilih alat dari <a href="katalog.php" style="text-decoration:underline;">katalog</a> terlebih dahulu.</div>
        <?php else: ?>

            <div class="tabel-wrap" style="margin-bottom:24px;">
                <table>
                    <thead>
                        <tr><th>Alat</th><th>Tanggal Sewa</th><th>Jumlah</th><th>Subtotal</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($item_keranjang as $item): ?>
                            <tr>
                                <td><?= bersihkan($item['nama_alat']) ?></td>
                                <td><?= date('d/m/Y', strtotime($item['tanggal_mulai'])) ?> &rarr; <?= date('d/m/Y', strtotime($item['tanggal_selesai'])) ?></td>
                                <td><?= (int) $item['jumlah'] ?> unit</td>
                                <td><?= formatRupiah($item['subtotal']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="checkout-grid">
                <div class="form-box">
                    <div class="ringkasan-biaya" style="margin-bottom:24px;">
                        <div class="baris total"><span>Total Keseluruhan</span><span><?= formatRupiah($grand_total) ?></span></div>
                    </div>

                    <form method="post" action="checkout.php" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                        <div class="form-row">
                            <div class="form-group">
                                <label>Nama Lengkap</label>
                                <input type="text" name="nama_penyewa" required value="<?= bersihkan($_POST['nama_penyewa'] ?? $akun['nama_lengkap']) ?>">
                            </div>
                            <div class="form-group">
                                <label>Nomor HP</label>
                                <input type="text" name="no_hp" placeholder="08xxxxxxxxxx" required value="<?= bersihkan($_POST['no_hp'] ?? $akun['no_hp']) ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Email (opsional)</label>
                            <input type="email" name="email" value="<?= bersihkan($_POST['email'] ?? $akun['email']) ?>">
                        </div>
                        <div class="form-hint" style="margin-top:-10px; margin-bottom:14px;">Data terisi otomatis dari akun kamu, bisa diubah jika perlu.</div>

                        <div class="form-group">
                            <label>Catatan (opsional)</label>
                            <textarea name="catatan" rows="3" placeholder="Contoh: ambil sore hari, butuh tambahan patok, dll."><?= bersihkan($_POST['catatan'] ?? '') ?></textarea>
                        </div>

                        <div class="form-group">
                            <label>Bukti Pembayaran</label>
                            <input type="file" name="bukti_pembayaran" accept="image/jpeg,image/png,image/webp" required>
                            <div class="form-hint">Transfer/scan QRIS sesuai total di samping, lalu unggah screenshot atau foto struknya di sini. Format JPG/PNG/WEBP, maks 2MB.</div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">Konfirmasi & Pesan Sekarang</button>
                    </form>
                </div>

                <aside class="payment-card">
                    <div class="payment-card-badge">Info Pembayaran</div>
                    <h3>Transfer Manual</h3>
                    <div class="rekening-box">
                        <span class="bank">Bank BCA</span>
                        <span class="nomor">1234 5678 90</span>
                        <span class="atasnama">a.n. TrekKit Camping</span>
                    </div>

                    <div class="trail-divider" style="margin:20px 0;"><span>Atau</span></div>

                    <h3>Scan QRIS</h3>
                    <div class="qris-box">
                        <img src="assets/img/qris-dummy.svg" alt="QRIS Dummy TrekKit">
                    </div>
                    <p class="form-hint" style="text-align:center; margin-top:8px;">*QRIS contoh (dummy) untuk keperluan tugas.</p>

                    <p style="font-size:0.85rem; margin-top:16px;">Setelah transfer, unggah bukti pembayaran di form sebelah kiri lalu klik <strong>Konfirmasi & Pesan Sekarang</strong>.</p>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
