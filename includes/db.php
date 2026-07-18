<?php
// Koneksi database menggunakan PDO
$db_host = 'sql302.infinityfree.com';
$db_name = 'if0_42421286_rental_camping';
$db_user = 'if0_42421286';
$db_pass = 'lE10sRo9wfk';

try {
    $pdo = new PDO(
        "mysql:host={$db_host};dbname={$db_name};charset=utf8mb4",
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Koneksi database gagal: ' . $e->getMessage());
}
