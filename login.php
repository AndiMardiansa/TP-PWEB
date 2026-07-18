<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Sudah login? langsung arahkan sesuai role
if (!empty($_SESSION['user_id'])) {
    redirect(($_SESSION['user_role'] ?? 'user') === 'admin' ? 'admin/dashboard.php' : 'index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = bersihkan($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $errors[] = 'Email dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM pengguna WHERE email = ?");
        $stmt->execute([$email]);
        $pengguna = $stmt->fetch();

        if ($pengguna && password_verify($password, $pengguna['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = $pengguna['id'];
            $_SESSION['user_nama'] = $pengguna['nama_lengkap'];
            $_SESSION['user_role'] = $pengguna['role'];

            redirect($pengguna['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php');
        } else {
            $errors[] = 'Email atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Masuk — TrekKit</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="halaman-auth">

<div class="form-box" style="width:100%; max-width:400px;">
    <div class="brand" style="color: var(--hijau-tua); margin-bottom: 6px;">Trek<span>Kit</span></div>
    <p class="form-hint" style="margin-bottom:20px;">Masuk untuk mulai menyewa alat camping</p>

    <?php tampilkanFlash(); ?>

    <?php if (!empty($errors)): ?>
        <div class="flash flash-gagal">
            <?php foreach ($errors as $e): ?><?= bersihkan($e) ?><br><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" action="login.php">
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" required autofocus value="<?= bersihkan($_POST['email'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Masuk</button>
    </form>

    <p class="form-hint" style="text-align:center; margin-top:18px;">
        Belum punya akun? <a href="register.php" style="color: var(--oranye-api-gelap); font-weight:700; text-decoration:underline;">Daftar di sini</a>
    </p>
</div>

</body>
</html>
