-- =====================================================
-- Sistem Pengelolaan Persewaan Alat Camping
-- Database: rental_camping
-- =====================================================

CREATE DATABASE IF NOT EXISTS rental_camping CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rental_camping;

-- -----------------------------------------------------
-- Tabel kategori alat
-- -----------------------------------------------------
CREATE TABLE kategori (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_kategori VARCHAR(50) NOT NULL
);

INSERT INTO kategori (nama_kategori) VALUES
('Tenda'), ('Tidur'), ('Memasak'), ('Penerangan'), ('Tas & Carrier');

-- -----------------------------------------------------
-- Tabel alat
-- -----------------------------------------------------
CREATE TABLE alat (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_alat VARCHAR(100) NOT NULL,
  kategori_id INT,
  deskripsi TEXT,
  harga_per_hari INT NOT NULL,
  stok INT NOT NULL DEFAULT 1,
  foto VARCHAR(255) DEFAULT 'default.jpg',
  status ENUM('tersedia','tidak_tersedia') DEFAULT 'tersedia',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE SET NULL
);

INSERT INTO alat (nama_alat, kategori_id, deskripsi, harga_per_hari, stok, foto) VALUES
('Tenda Dome 4 Orang', 1, 'Tenda dome kapasitas 4 orang, waterproof, mudah dipasang, cocok untuk pendakian maupun camping keluarga.', 50000, 5, 'tenda-dome.jpg'),
('Tenda Ultralight 2 Orang', 1, 'Tenda ringan untuk pendaki solo/berdua, bobot di bawah 2kg, tahan angin kencang.', 65000, 3, 'tenda-ultralight.jpg'),
('Sleeping Bag Gunung', 2, 'Sleeping bag tahan suhu hingga 5 derajat celcius, bahan polar tebal.', 25000, 10, 'sleeping-bag.jpg'),
('Matras Camping', 2, 'Matras foam lipat, ringan, dan tahan lembab.', 10000, 15, 'matras.jpg'),
('Kompor Portable + Gas', 3, 'Kompor lipat portable lengkap dengan tabung gas mini, api stabil untuk masak di alam terbuka.', 20000, 8, 'kompor.jpg'),
('Nesting Set Cooking', 3, 'Set panci dan wajan travel, ringan, muat untuk 2-4 orang.', 15000, 8, 'nesting.jpg'),
('Headlamp LED', 4, 'Lampu kepala LED terang, baterai tahan lama, wajib untuk night hike.', 10000, 20, 'headlamp.jpg'),
('Lampu Tenda Gantung', 4, 'Lampu LED gantung untuk penerangan dalam tenda, hemat baterai.', 8000, 12, 'lampu-tenda.jpg'),
('Carrier 60L', 5, 'Tas gunung kapasitas 60 liter, rangka kokoh, banyak kompartemen.', 30000, 6, 'carrier.jpg'),
('Cover Bag Waterproof', 5, 'Pelindung tas dari hujan, universal untuk semua ukuran carrier.', 5000, 10, 'cover-bag.jpg');

-- -----------------------------------------------------
-- Tabel pengguna (satu tabel untuk penyewa & admin, dibedakan oleh role)
-- -----------------------------------------------------
CREATE TABLE pengguna (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_lengkap VARCHAR(100) NOT NULL,
  email VARCHAR(100) UNIQUE NOT NULL,
  no_hp VARCHAR(20),
  password VARCHAR(255) NOT NULL,
  role ENUM('user','admin') DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Password default akun contoh: admin123 / user123 (hash di bawah hanya contoh format).
-- Jalankan generate_password.php (disertakan) untuk membuat hash yang VALID di server Anda,
-- lalu update baris ini lewat query UPDATE seperti dijelaskan di README.
INSERT INTO pengguna (nama_lengkap, email, no_hp, password, role) VALUES
('Administrator', 'admin@trekkit.test', '081200000000', '$2y$10$92xSg8vKzYQwqOZ1M1e7Y.RaW5vhL0wJz9tYFj0MpXW6Ynqe1p1Nu', 'admin'),
('Andi Mahasiswa', 'andi@trekkit.test', '081211112222', '$2y$10$92xSg8vKzYQwqOZ1M1e7Y.RaW5vhL0wJz9tYFj0MpXW6Ynqe1p1Nu', 'user');

-- -----------------------------------------------------
-- Tabel keranjang (menampung alat sebelum checkout)
-- -----------------------------------------------------
CREATE TABLE keranjang (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pengguna_id INT NOT NULL,
  alat_id INT NOT NULL,
  jumlah INT NOT NULL DEFAULT 1,
  tanggal_mulai DATE NOT NULL,
  tanggal_selesai DATE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE,
  FOREIGN KEY (alat_id) REFERENCES alat(id) ON DELETE CASCADE
);

-- -----------------------------------------------------
-- Tabel reservasi
-- Catatan: kode_booking TIDAK unik lagi karena satu kali checkout
-- (dari keranjang berisi beberapa alat) menghasilkan beberapa baris
-- reservasi yang berbagi kode_booking yang sama.
-- -----------------------------------------------------
CREATE TABLE reservasi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode_booking VARCHAR(20) NOT NULL,
  pengguna_id INT NOT NULL,
  nama_penyewa VARCHAR(100) NOT NULL,
  no_hp VARCHAR(20) NOT NULL,
  email VARCHAR(100),
  alat_id INT NOT NULL,
  jumlah INT NOT NULL DEFAULT 1,
  tanggal_mulai DATE NOT NULL,
  tanggal_selesai DATE NOT NULL,
  total_hari INT NOT NULL,
  total_biaya INT NOT NULL,
  catatan TEXT,
  status ENUM('menunggu','disetujui','ditolak','selesai') DEFAULT 'menunggu',
  bukti_pembayaran VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_kode_booking (kode_booking),
  FOREIGN KEY (alat_id) REFERENCES alat(id),
  FOREIGN KEY (pengguna_id) REFERENCES pengguna(id)
);

-- -----------------------------------------------------
-- MIGRASI: jika database kamu sudah ada sebelumnya (belum
-- mengandung kolom bukti_pembayaran), jalankan query ini
-- sekali saja lewat phpMyAdmin/CLI MySQL:
--
--   ALTER TABLE reservasi ADD COLUMN bukti_pembayaran VARCHAR(255) DEFAULT NULL AFTER status;
-- -----------------------------------------------------

-- -----------------------------------------------------
-- Tambahan 2026-12-12: kategori Aksesoris + 8 alat baru
-- (harga mengacu pada harga sewa tempat rental di Jogja/Garut, Des 2026)
-- -----------------------------------------------------
INSERT INTO kategori (nama_kategori) VALUES
('Aksesoris');

INSERT INTO alat (nama_alat, kategori_id, deskripsi, harga_per_hari, stok, foto) VALUES
('Tenda Dome 6 Orang', 1, 'Tenda dome kapasitas 6 orang, cocok untuk rombongan atau camping keluarga besar, waterproof dan ventilasi bagus.', 75000, 3, 'tenda-dome-6.png'),
('Flysheet 3x4', 1, 'Flysheet ukuran 3x4 meter, pelindung tambahan dari hujan dan panas, bisa dipasang sebagai atap bivak.', 15000, 8, 'flysheet.png'),
('Matras Aluminium Foil', 2, 'Matras tipis berlapis aluminium foil, hangat, tahan lembap, dan ringan dibawa.', 10000, 12, 'matras-foil.png'),
('Daypack 25L', 5, 'Tas harian 25 liter untuk tektok atau jalan santai, ringan dengan banyak kantong.', 18000, 6, 'daypack.png'),
('Trekking Pole Sepasang', 6, 'Sepasang tongkat pendakian lipat, meringankan beban lutut saat naik dan turun gunung.', 12000, 10, 'trekking-pole.png'),
('Hammock', 6, 'Hammock lipat praktis untuk bersantai di antara dua pohon, mudah dipasang.', 10000, 8, 'hammock.png'),
('Kursi Lipat Camping', 6, 'Kursi lipat outdoor ringan, nyaman untuk bersantai di depan tenda.', 15000, 10, 'kursi-lipat.png'),
('Meja Lipat Camping', 6, 'Meja lipat kecil untuk memasak atau makan bersama di area camp.', 15000, 6, 'meja-lipat.png');
