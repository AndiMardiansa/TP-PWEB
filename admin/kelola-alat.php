<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
requireAdmin();

$admin_halaman = 'alat';
$aksi = $_GET['aksi'] ?? 'daftar';
$errors = [];

$kategori_list = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();

$folder_upload = '../assets/img/alat/';

/**
 * Simpan file foto yang diupload, kembalikan nama file baru atau null jika tidak ada upload
 */
function simpanFoto($file, $folder_upload, &$errors) {
    if (empty($file['name'])) return null;

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Gagal mengupload foto.';
        return null;
    }

    $ekstensi_diizinkan = ['jpg', 'jpeg', 'png', 'webp'];
    $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ekstensi, $ekstensi_diizinkan, true)) {
        $errors[] = 'Format foto harus JPG, PNG, atau WEBP.';
        return null;
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        $errors[] = 'Ukuran foto maksimal 2MB.';
        return null;
    }

    $nama_baru = 'alat-' . time() . '-' . bin2hex(random_bytes(3)) . '.' . $ekstensi;
    if (!move_uploaded_file($file['tmp_name'], $folder_upload . $nama_baru)) {
        $errors[] = 'Gagal menyimpan file foto ke server.';
        return null;
    }
    return $nama_baru;
}

// ---------- Simpan (tambah / edit) ----------
if ($aksi === 'simpan' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id             = (int) ($_POST['id'] ?? 0);
    $nama_alat      = bersihkan($_POST['nama_alat'] ?? '');
    $kategori_id    = (int) ($_POST['kategori_id'] ?? 0) ?: null;
    $deskripsi      = bersihkan($_POST['deskripsi'] ?? '');
    $harga_per_hari = (int) ($_POST['harga_per_hari'] ?? 0);
    $stok           = (int) ($_POST['stok'] ?? 0);
    $status         = $_POST['status'] === 'tidak_tersedia' ? 'tidak_tersedia' : 'tersedia';

    if ($nama_alat === '') $errors[] = 'Nama alat wajib diisi.';
    if ($harga_per_hari <= 0) $errors[] = 'Harga sewa harus lebih dari 0.';
    if ($stok < 0) $errors[] = 'Stok tidak boleh negatif.';

    $nama_foto = simpanFoto($_FILES['foto'] ?? [], $folder_upload, $errors);

    if (empty($errors)) {
        if ($id > 0) {
            // Update — foto hanya diganti jika ada upload baru
            if ($nama_foto) {
                $stmt = $pdo->prepare(
                    "UPDATE alat SET nama_alat=?, kategori_id=?, deskripsi=?, harga_per_hari=?, stok=?, status=?, foto=? WHERE id=?"
                );
                $stmt->execute([$nama_alat, $kategori_id, $deskripsi, $harga_per_hari, $stok, $status, $nama_foto, $id]);
            } else {
                $stmt = $pdo->prepare(
                    "UPDATE alat SET nama_alat=?, kategori_id=?, deskripsi=?, harga_per_hari=?, stok=?, status=? WHERE id=?"
                );
                $stmt->execute([$nama_alat, $kategori_id, $deskripsi, $harga_per_hari, $stok, $status, $id]);
            }
            setFlash('sukses', 'Alat berhasil diperbarui.');
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO alat (nama_alat, kategori_id, deskripsi, harga_per_hari, stok, status, foto)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([$nama_alat, $kategori_id, $deskripsi, $harga_per_hari, $stok, $status, $nama_foto ?: 'default.jpg']);
            setFlash('sukses', 'Alat baru berhasil ditambahkan.');
        }
        redirect('kelola-alat.php');
    }
}

// ---------- Hapus ----------
if ($aksi === 'hapus' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    try {
        $stmt = $pdo->prepare("DELETE FROM alat WHERE id = ?");
        $stmt->execute([$id]);
        setFlash('sukses', 'Alat berhasil dihapus.');
    } catch (PDOException $e) {
        setFlash('gagal', 'Alat tidak bisa dihapus karena masih memiliki riwayat reservasi.');
    }
    redirect('kelola-alat.php');
}

// ---------- Data untuk form edit ----------
$alat_edit = null;
if ($aksi === 'edit') {
    $stmt = $pdo->prepare("SELECT * FROM alat WHERE id = ?");
    $stmt->execute([(int) ($_GET['id'] ?? 0)]);
    $alat_edit = $stmt->fetch();
    if (!$alat_edit) { setFlash('gagal', 'Alat tidak ditemukan.'); redirect('kelola-alat.php'); }
}

// ---------- Data untuk daftar ----------
$daftar_alat = [];
if ($aksi === 'daftar') {
    $daftar_alat = $pdo->query(
        "SELECT a.*, k.nama_kategori FROM alat a LEFT JOIN kategori k ON k.id = a.kategori_id ORDER BY a.id DESC"
    )->fetchAll();
}

$judul_halaman = 'Kelola Alat';
require_once 'includes/admin-header.php';
?>

<?php tampilkanFlash(); ?>

<?php if ($aksi === 'daftar'): ?>

    <div class="admin-topbar">
        <h2 class="mb-0">Kelola Alat</h2>
        <a href="kelola-alat.php?aksi=tambah" class="btn btn-primary">+ Tambah Alat</a>
    </div>

    <div class="tabel-wrap">
        <table>
            <thead>
                <tr><th>Foto</th><th>Nama Alat</th><th>Kategori</th><th>Harga/Hari</th><th>Stok</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                <?php if (empty($daftar_alat)): ?>
                    <tr><td colspan="7">Belum ada data alat.</td></tr>
                <?php else: foreach ($daftar_alat as $a): ?>
                    <tr>
                        <td><img src="../assets/img/alat/<?= bersihkan($a['foto']) ?>" alt="" style="width:56px;height:42px;object-fit:cover;border-radius:4px;"></td>
                        <td><?= bersihkan($a['nama_alat']) ?></td>
                        <td><?= bersihkan($a['nama_kategori'] ?? '-') ?></td>
                        <td><?= formatRupiah($a['harga_per_hari']) ?></td>
                        <td><?= (int) $a['stok'] ?></td>
                        <td><span class="stok-badge <?= $a['status'] === 'tersedia' ? 'stok-tersedia' : 'stok-habis' ?>"><?= $a['status'] === 'tersedia' ? 'Tersedia' : 'Nonaktif' ?></span></td>
                        <td class="flex">
                            <a href="kelola-alat.php?aksi=edit&id=<?= $a['id'] ?>" class="btn btn-dark btn-sm">Edit</a>
                            <form method="post" action="kelola-alat.php?aksi=hapus" onsubmit="return confirm('Hapus alat ini?');" style="margin:0;">
                                <input type="hidden" name="id" value="<?= $a['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

<?php else: /* form tambah / edit */ ?>

    <div class="admin-topbar">
        <h2 class="mb-0"><?= $alat_edit ? 'Edit Alat' : 'Tambah Alat Baru' ?></h2>
        <a href="kelola-alat.php" class="btn btn-outline" style="color:var(--hijau-tua); border-color:var(--hijau-tua);">Kembali</a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="flash flash-gagal">
            <?php foreach ($errors as $e): ?><?= bersihkan($e) ?><br><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="form-box" style="max-width:560px;">
        <form method="post" action="kelola-alat.php?aksi=simpan" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= $alat_edit['id'] ?? 0 ?>">

            <div class="form-group">
                <label>Nama Alat</label>
                <input type="text" name="nama_alat" required value="<?= bersihkan($alat_edit['nama_alat'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>Kategori</label>
                <select name="kategori_id">
                    <option value="">-- Pilih Kategori --</option>
                    <?php foreach ($kategori_list as $k): ?>
                        <option value="<?= $k['id'] ?>" <?= (isset($alat_edit['kategori_id']) && $alat_edit['kategori_id'] == $k['id']) ? 'selected' : '' ?>>
                            <?= bersihkan($k['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Deskripsi</label>
                <textarea name="deskripsi" rows="3"><?= bersihkan($alat_edit['deskripsi'] ?? '') ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Harga Sewa / Hari (Rp)</label>
                    <input type="number" name="harga_per_hari" min="1" required value="<?= $alat_edit['harga_per_hari'] ?? '' ?>">
                </div>
                <div class="form-group">
                    <label>Stok</label>
                    <input type="number" name="stok" min="0" required value="<?= $alat_edit['stok'] ?? 1 ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <option value="tersedia" <?= (($alat_edit['status'] ?? '') === 'tersedia') ? 'selected' : '' ?>>Tersedia</option>
                    <option value="tidak_tersedia" <?= (($alat_edit['status'] ?? '') === 'tidak_tersedia') ? 'selected' : '' ?>>Tidak Tersedia</option>
                </select>
            </div>

            <div class="form-group">
                <label>Foto Alat</label>
                <input type="file" name="foto" accept=".jpg,.jpeg,.png,.webp">
                <div class="form-hint">
                    <?= $alat_edit ? 'Biarkan kosong jika tidak ingin mengganti foto.' : 'Format JPG/PNG/WEBP, maksimal 2MB.' ?>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block"><?= $alat_edit ? 'Simpan Perubahan' : 'Tambah Alat' ?></button>
        </form>
    </div>

<?php endif; ?>

<?php require_once 'includes/admin-footer.php'; ?>
