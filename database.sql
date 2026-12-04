-- ============================================================
-- AmanYa (versi 2) - database MySQL / MariaDB untuk XAMPP
-- Cara pakai: phpMyAdmin > tab "Import" > pilih file ini > Kirim.
-- PERINGATAN: file ini menghapus tabel lama (DROP TABLE) lalu membuatnya
-- ulang. Jangan di-import ulang kalau Anda sudah punya data penting.
-- Sudah punya data dari versi sebelumnya? Pakai migrasi_v2.sql, BUKAN file ini.
-- ============================================================

CREATE DATABASE IF NOT EXISTS amanya CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE amanya;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS reset_password;
DROP TABLE IF EXISTS tempat_suka;
DROP TABLE IF EXISTS laporan_disabilitas;
DROP TABLE IF EXISTS laporan;
DROP TABLE IF EXISTS tempat_disabilitas;
DROP TABLE IF EXISTS tempat;
DROP TABLE IF EXISTS kategori_tempat;
DROP TABLE IF EXISTS berita;
DROP TABLE IF EXISTS jenis_disabilitas;
DROP TABLE IF EXISTS kota;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- Pengguna. Kolom "role" menentukan user biasa atau admin.
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama_lengkap  VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  password      VARCHAR(255) NOT NULL,   -- hash bcrypt (password_hash). Akun lama berisi teks biasa otomatis di-hash saat masuk
  role          ENUM('user','admin') NOT NULL DEFAULT 'user',
  terakhir_email_login DATETIME NULL,    -- membatasi email pemberitahuan masuk
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE kota (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- "ikon" = id simbol di includes/ikon.php
CREATE TABLE jenis_disabilitas (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(30) NOT NULL UNIQUE,
  nama VARCHAR(80) NOT NULL,
  ikon VARCHAR(30) NOT NULL
) ENGINE=InnoDB;

-- Jenis tempat (tempat makan, ibadah, dst.) untuk filter. "ikon" = id simbol di includes/ikon.php
CREATE TABLE kategori_tempat (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(30) NOT NULL UNIQUE,
  nama VARCHAR(80) NOT NULL,
  ikon VARCHAR(30) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE tempat (
  id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama                  VARCHAR(150) NOT NULL,
  kota_id               INT UNSIGNED NOT NULL,
  alamat                VARCHAR(255) NOT NULL,
  deskripsi             TEXT NULL,
  gambar                TEXT NULL,   -- satu path per baris, mis. assets/img/taman1.jpg
  kategori_id           INT UNSIGNED NULL,
  lat                   DECIMAL(9,6) NULL,   -- koordinat dari Google Maps (untuk jarak dan peta)
  lng                   DECIMAL(9,6) NULL,
  terakhir_diverifikasi DATE NULL,
  created_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (kota_id) REFERENCES kota(id),
  FOREIGN KEY (kategori_id) REFERENCES kategori_tempat(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Suka (nilai 1) dan tidak suka (nilai -1). Satu pengguna satu nilai per tempat.
CREATE TABLE tempat_suka (
  tempat_id  INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NOT NULL,
  nilai      TINYINT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (tempat_id, user_id),
  FOREIGN KEY (tempat_id) REFERENCES tempat(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Tautan lupa kata sandi. Yang disimpan hanya hash token (bukan token-nya), berlaku 1 jam, sekali pakai.
CREATE TABLE reset_password (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  token_hash  CHAR(64) NOT NULL UNIQUE,
  kedaluwarsa DATETIME NOT NULL,
  dipakai     TINYINT(1) NOT NULL DEFAULT 0,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tempat_disabilitas (
  tempat_id      INT UNSIGNED NOT NULL,
  disabilitas_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (tempat_id, disabilitas_id),
  FOREIGN KEY (tempat_id) REFERENCES tempat(id) ON DELETE CASCADE,
  FOREIGN KEY (disabilitas_id) REFERENCES jenis_disabilitas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE berita (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  judul      VARCHAR(200) NOT NULL,
  ringkasan  VARCHAR(300) NOT NULL,
  isi        MEDIUMTEXT NOT NULL,
  gambar     VARCHAR(255) NULL,      -- path gambar, mis. assets/img/berita1.jpg
  tanggal    DATE NOT NULL,
  penulis_id INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (penulis_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE laporan (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tempat_id  INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NOT NULL,
  yang_lain  TINYINT(1) NOT NULL DEFAULT 0,
  alasan     TEXT NOT NULL,
  status     ENUM('baru','diproses','ditolak','selesai') NOT NULL DEFAULT 'baru',   -- diproses = laporan diterima admin
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tempat_id) REFERENCES tempat(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE laporan_disabilitas (
  laporan_id     INT UNSIGNED NOT NULL,
  disabilitas_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (laporan_id, disabilitas_id),
  FOREIGN KEY (laporan_id) REFERENCES laporan(id) ON DELETE CASCADE,
  FOREIGN KEY (disabilitas_id) REFERENCES jenis_disabilitas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Data awal ----------
-- Urutan id jenis_disabilitas = urutan abjad: 1 Buta, 2 Buta Warna, 3 Pengguna Kursi Roda,
-- 4 Penglihatan Terbatas, 5 Tuli.
INSERT INTO kota (nama) VALUES ('Makassar');

INSERT INTO jenis_disabilitas (kode, nama, ikon) VALUES
 ('buta',       'Buta',                 'i-mata-coret'),
 ('butawarna',  'Buta Warna',           'i-warna'),
 ('kursiroda',  'Pengguna Kursi Roda',  'i-kursi-roda'),
 ('penglihatan','Penglihatan Terbatas', 'i-mata'),
 ('tuli',       'Tuli',                 'i-telinga');

-- Urutan id kategori_tempat = abjad: 1 Belanja, 2 Kesehatan, 3 Layanan publik, 4 Pendidikan,
-- 5 Taman dan wisata, 6 Tempat ibadah, 7 Tempat makan.
INSERT INTO kategori_tempat (kode, nama, ikon) VALUES
 ('belanja',    'Belanja',          'i-belanja'),
 ('kesehatan',  'Kesehatan',        'i-kesehatan'),
 ('layanan',    'Layanan publik',   'i-layanan'),
 ('pendidikan', 'Pendidikan',       'i-pendidikan'),
 ('taman',      'Taman dan wisata', 'i-taman'),
 ('ibadah',     'Tempat ibadah',    'i-ibadah'),
 ('makan',      'Tempat makan',     'i-makan');

-- DATA CONTOH SAJA. Nama, alamat, dan kecocokan sengaja dibuat fiktif supaya
-- tidak menyebut klaim palsu tentang tempat nyata. Ganti lewat dasbor admin
-- setelah Anda punya data yang sudah diverifikasi langsung di lapangan.
INSERT INTO tempat (nama, kota_id, alamat, deskripsi, gambar, kategori_id, lat, lng, terakhir_diverifikasi) VALUES
 ('Contoh Tempat A (data contoh)', 1, 'Jl. Contoh No. 1', 'Ini data contoh untuk menguji tampilan. Ganti dengan tempat yang sudah Anda survei.', '', 5, -5.143000, 119.412000, NULL),
 ('Contoh Tempat B (data contoh)', 1, 'Jl. Contoh No. 2', 'Ini data contoh untuk menguji tampilan. Ganti dengan tempat yang sudah Anda survei.', '', 7, -5.150000, 119.432000, NULL),
 ('Contoh Tempat C (data contoh)', 1, 'Jl. Contoh No. 3', 'Ini data contoh untuk menguji tampilan. Ganti dengan tempat yang sudah Anda survei.', '', 2, -5.165000, 119.440000, NULL);

INSERT INTO tempat_disabilitas (tempat_id, disabilitas_id) VALUES
 (1,5),(1,3),
 (2,1),(2,2),(2,4),
 (3,1),(3,2),(3,3),(3,4),(3,5);

INSERT INTO berita (judul, ringkasan, isi, gambar, tanggal) VALUES
 ('Berita contoh pertama (data contoh)',
  'Ringkasan singkat berita contoh. Hapus atau ganti lewat dasbor admin.',
  'Ini adalah isi berita contoh. Kalimat ini dipakai untuk menguji tombol suara pada setiap kalimat.\n\nIni paragraf kedua. Admin dapat menambah, mengubah, dan menghapus berita dari dasbor admin.',
  '', CURDATE()),
 ('Berita contoh kedua (data contoh)',
  'Ringkasan singkat berita contoh kedua.',
  'Isi berita contoh kedua. Ganti dengan berita sungguhan tentang aksesibilitas di Makassar.',
  '', CURDATE()),
 ('Berita contoh ketiga (data contoh)',
  'Ringkasan singkat berita contoh ketiga.',
  'Isi berita contoh ketiga. Ganti dengan berita sungguhan tentang aksesibilitas di Makassar.',
  '', CURDATE());

-- Akun admin pertama TIDAK dibuat di sini. Tambahkan lewat phpMyAdmin (tabel users,
-- kolom role diisi "admin"); lihat PANDUAN.md.
