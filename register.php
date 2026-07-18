<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (!empty($_SESSION['user_id'])) {
    redirect(($_SESSION['user_role'] ?? 'user') === 'admin' ? 'admin/dashboard.php' : 'index.php');
}

$errors = [];
$nama_lengkap = $email = $no_hp = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap     = bersihkan($_POST['nama_lengkap'] ?? '');
    $email            = bersihkan($_POST['email'] ?? '');
    $no_hp            = bersihkan($_POST['no_hp'] ?? '');
    $password         = $_POST['password'] ?? '';
    $konfirmasi       = $_POST['konfirmasi_password'] ?? '';

    if ($nama_lengkap === '') $errors[] = 'Nama lengkap wajib diisi.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';
    if (!preg_match('/^[0-9+\-\s]{9,15}$/', $no_hp)) $errors[] = 'Nomor HP tidak valid.';
    if (strlen($password) < 6) $errors[] = 'Password minimal 6 karakter.';
    if ($password !== $konfirmasi) $errors[] = 'Konfirmasi password tidak cocok.';

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM pengguna WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'Email ini sudah terdaftar. Silakan masuk.';
        }
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(
            "INSERT INTO pengguna (nama_lengkap, email, no_hp, password, role) VALUES (?, ?, ?, ?, 'user')"
        );
        $stmt->execute([$nama_lengkap, $email, $no_hp, $hash]);

        // Langsung login-kan pengguna setelah daftar
        // session_regenerate_id(true);
        // $_SESSION['user_id']   = $pdo->lastInsertId();
        // $_SESSION['user_nama'] = $nama_lengkap;
        // $_SESSION['user_role'] = 'user';

        setFlash('sukses', 'Akun berhasil dibuat. Silahkan login!');
        redirect('login.php');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Daftar Akun — TrekKit</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="halaman-auth">

<div class="form-box" style="width:100%; max-width:440px;">
    <div class="brand" style="color: var(--hijau-tua); margin-bottom: 6px;">Trek<span>Kit</span></div>
    <p class="form-hint" style="margin-bottom:20px;">Buat akun baru untuk mulai menyewa</p>

    <?php if (!empty($errors)): ?>
        <div class="flash flash-gagal">
            <?php foreach ($errors as $e): ?><?= bersihkan($e) ?><br><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" action="register.php">
        <div class="form-group">
            <label>Nama Lengkap</label>
            <input type="text" name="nama_lengkap" required value="<?= bersihkan($nama_lengkap) ?>">
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" required value="<?= bersihkan($email) ?>">
        </div>
        <div class="form-group">
            <label>Nomor HP</label>
            <input type="text" name="no_hp" placeholder="08xxxxxxxxxx" required value="<?= bersihkan($no_hp) ?>">
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required minlength="6">
            </div>
            <div class="form-group">
                <label>Konfirmasi Password</label>
                <input type="password" name="konfirmasi_password" required minlength="6">
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Daftar</button>
    </form>

    <p class="form-hint" style="text-align:center; margin-top:18px;">
        Sudah punya akun? <a href="login.php" style="color: var(--oranye-api-gelap); font-weight:700; text-decoration:underline;">Masuk di sini</a>
    </p>
</div>

</body>
</html>
