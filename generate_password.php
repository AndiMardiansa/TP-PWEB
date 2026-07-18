<?php
/**
 * Jalankan file ini SEKALI lewat browser (misal: http://localhost/rental-camping/generate_password.php)
 * untuk membuat hash password yang valid buat akun contoh di tabel `pengguna`.
 * Setelah selesai, HAPUS file ini dari server.
 */

$akun = [
    'admin@trekkit.test' => 'admin123',
    'andi@trekkit.test'  => 'user123',
];

foreach ($akun as $email => $password_polos) {
    $hash = password_hash($password_polos, PASSWORD_DEFAULT);
    echo "Email       : " . htmlspecialchars($email) . "<br>";
    echo "Password    : " . htmlspecialchars($password_polos) . "<br>";
    echo "Hash bcrypt : " . $hash . "<br>";
    echo "<code>UPDATE pengguna SET password = '" . $hash . "' WHERE email = '" . $email . "';</code>";
    echo "<hr>";
}
