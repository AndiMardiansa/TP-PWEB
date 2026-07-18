# TrekKit — Sistem Pengelolaan Persewaan Alat Camping

Proyek tugas individu. Dibangun murni dengan **PHP native (PDO) + HTML + CSS + Vanilla JS** — tanpa framework, tanpa CMS.

## 1. Persiapan Server

1. Butuh **PHP 8+** dan **MySQL/MariaDB** (misalnya lewat XAMPP/Laragon).
2. Letakkan seluruh folder `rental-camping/` ke dalam folder `htdocs` (XAMPP) atau `www` (Laragon).
3. Buat database dengan menjalankan file `database.sql` lewat phpMyAdmin (tab **Import**) atau via terminal:
   ```
   mysql -u root -p < database.sql
   ```
   Ini akan membuat database `rental_camping` lengkap dengan tabel dan data contoh (10 alat, 5 kategori).
4. Sesuaikan kredensial database di `includes/db.php` jika perlu (`$db_user`, `$db_pass`).

## 2. Login & Akun Contoh

Sistem sekarang punya **satu pintu login** (`login.php`) untuk semua orang. Setelah berhasil masuk, sistem otomatis mengarahkan sesuai peran akun:
- **role `user`** → diarahkan ke `index.php` (beranda, bisa sewa alat)
- **role `admin`** → diarahkan ke `admin/dashboard.php` (panel kelola alat & pesanan)

Pengguna baru bisa mendaftar sendiri lewat `register.php` — akun yang dibuat lewat form ini otomatis berperan `user` (akun `admin` hanya dibuat manual lewat database, tidak lewat form pendaftaran, demi keamanan).

Karena hash password contoh di `database.sql` hanya placeholder, **buat hash yang valid** dulu:

1. Buka `http://localhost/rental-camping/generate_password.php` di browser. File ini akan menampilkan hash bcrypt yang valid untuk dua akun contoh.
2. Salin hash yang muncul, lalu jalankan query yang ditampilkan di phpMyAdmin (tab SQL), misalnya:
   ```sql
   UPDATE pengguna SET password = 'HASIL_HASH_DISINI' WHERE email = 'admin@trekkit.test';
   UPDATE pengguna SET password = 'HASIL_HASH_DISINI_LAIN' WHERE email = 'andi@trekkit.test';
   ```
3. Hapus file `generate_password.php` dari server setelah selesai (alasan keamanan).
4. Login di `http://localhost/rental-camping/login.php` dengan salah satu akun contoh:
   - **Admin** — email: `admin@trekkit.test`, password: `admin123`
   - **User** — email: `andi@trekkit.test`, password: `user123`

## 3. Struktur Folder

```
rental-camping/
├── login.php               → Pintu masuk tunggal (redirect sesuai role setelah login)
├── register.php            → Pendaftaran akun baru (selalu role user)
├── logout.php               → Keluar (hapus sesi, untuk user maupun admin)
├── index.php               → Beranda (wajib login)
├── katalog.php             → Daftar alat + filter kategori (wajib login)
├── detail-alat.php         → Detail alat + estimasi biaya real-time (JS), tombol "Tambah ke Keranjang"
├── keranjang.php           → Isi keranjang: lihat, hapus item, lanjut ke checkout
├── checkout.php            → Isi data kontak sekali untuk semua item keranjang, buat satu kode booking
├── konfirmasi.php          → Halaman sukses setelah checkout (tampilkan semua item + kode booking)
├── status-pesanan.php      → Riwayat pesanan milik akun yang login (kode, alat, tanggal, total, status)
├── database.sql            → Skema + data contoh
├── generate_password.php   → Helper sekali pakai untuk membuat hash password akun contoh
├── includes/
│   ├── db.php              → Koneksi PDO
│   ├── functions.php       → Helper (format rupiah, cek stok, kode booking, requireLogin, requireAdmin, dll)
│   ├── header.php / footer.php
├── admin/
│   ├── dashboard.php       → Ringkasan statistik (wajib login + role admin)
│   ├── kelola-alat.php     → CRUD alat + upload foto
│   ├── kelola-pesanan.php  → Approve/tolak/selesaikan pesanan
│   └── includes/admin-header.php / admin-footer.php
└── assets/
    ├── css/style.css       → Semua styling (tanpa Bootstrap/Tailwind)
    ├── js/main.js
    └── img/alat/           → Tempat menyimpan foto alat yang diupload admin
```

## 4. Alur Sistem

**Pengunjung baru:** Daftar akun (`register.php`) → otomatis login → Beranda.

**Penyewa (role `user`):** Login → Beranda → Katalog → Detail Alat (cek estimasi biaya → Tambah ke Keranjang) → ulangi untuk alat lain → Keranjang (bisa hapus item) → Checkout (isi data kontak sekali untuk semua item) → Konfirmasi (dapat satu kode booking untuk semua alat) → cek riwayat kapan saja di Pesanan Saya.

**Admin (role `admin`):** Login (di pintu yang sama) → otomatis diarahkan ke Dashboard → Kelola Alat (tambah/edit/hapus + foto) → Kelola Pesanan (setujui/tolak/tandai selesai per alat).

Satu kali checkout dari keranjang bisa berisi beberapa alat sekaligus — semuanya akan berbagi **satu kode booking yang sama**, meski secara teknis tersimpan sebagai beberapa baris di tabel `reservasi` (satu baris per alat). Halaman "Pesanan Saya" mengelompokkan baris-baris tersebut kembali berdasarkan kode booking sebelum ditampilkan.

Satu tabel `pengguna` menyimpan kedua jenis akun, dibedakan lewat kolom `role` (`user` atau `admin`). Halaman publik dilindungi dengan `requireLogin()`, halaman admin dilindungi dengan `requireAdmin()` — keduanya ada di `includes/functions.php`.

Ketersediaan stok dihitung otomatis: sistem menjumlahkan semua reservasi berstatus *menunggu* atau *disetujui* yang tanggalnya beririsan dengan tanggal yang diminta, lalu membandingkannya dengan stok total — jadi tidak akan terjadi overbooking.

## 5. Konsep Desain

Palet **"Forest Night"** — hijau tua (`#16302A`) sebagai warna utama, oranye api unggun (`#E07A3F`) sebagai aksen CTA, krem (`#F5EFE6`) sebagai latar. Judul memakai font kondensed tegas **Anton**, teks isi **Nunito Sans**, dan kode/monospace **JetBrains Mono** untuk elemen teknis (kode booking, label kategori). Elemen ciri khas: **trail divider** (garis putus-putus ala jalur pendakian) sebagai pemisah antar section, dan **tiket booking** bergaya kartu izin masuk gunung untuk halaman konfirmasi.

## 6. Catatan

- Semua input pengguna disaring dengan `htmlspecialchars` dan query database memakai **prepared statements (PDO)** untuk mencegah SQL Injection.
- Form reservasi memakai **CSRF token** sederhana dan pola **Post-Redirect-Get** agar submit ulang saat refresh tidak menggandakan data.
- Password admin di-hash dengan `password_hash()` (bcrypt), tidak disimpan dalam bentuk teks biasa.
