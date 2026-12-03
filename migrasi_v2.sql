-- ============================================================
-- AmanYa - MIGRASI ke versi 2 (data lama TIDAK dihapus)
-- Cara pakai: phpMyAdmin > pilih database Anda (kolom kiri) > tab "Import"
-- > pilih file ini > Kirim. Jalankan SATU KALI saja.
-- Kalau muncul "Duplicate column name" atau "already exists", berarti bagian itu
-- sudah pernah dijalankan; abaikan atau hapus baris yang bersangkutan lalu ulangi.
-- Tidak memakai nama database, jadi cocok untuk hosting (database dipilih di phpMyAdmin).
-- ============================================================

-- 1. Jenis tempat untuk filter (tempat makan, ibadah, dst.)
CREATE TABLE IF NOT EXISTS kategori_tempat (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(30) NOT NULL UNIQUE,
  nama VARCHAR(80) NOT NULL,
  ikon VARCHAR(30) NOT NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO kategori_tempat (kode, nama, ikon) VALUES
 ('belanja',    'Belanja',          'i-belanja'),
 ('kesehatan',  'Kesehatan',        'i-kesehatan'),
 ('layanan',    'Layanan publik',   'i-layanan'),
 ('pendidikan', 'Pendidikan',       'i-pendidikan'),
 ('taman',      'Taman dan wisata', 'i-taman'),
 ('ibadah',     'Tempat ibadah',    'i-ibadah'),
 ('makan',      'Tempat makan',     'i-makan');

-- 2. Kategori dan koordinat tempat (diisi lewat admin; kosong = tidak ikut urutan jarak)
ALTER TABLE tempat
  ADD COLUMN kategori_id INT UNSIGNED NULL AFTER gambar,
  ADD COLUMN lat DECIMAL(9,6) NULL AFTER kategori_id,
  ADD COLUMN lng DECIMAL(9,6) NULL AFTER lat,
  ADD CONSTRAINT fk_tempat_kategori FOREIGN KEY (kategori_id) REFERENCES kategori_tempat(id) ON DELETE SET NULL;

-- 3. Suka / tidak suka
CREATE TABLE IF NOT EXISTS tempat_suka (
  tempat_id  INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NOT NULL,
  nilai      TINYINT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (tempat_id, user_id),
  FOREIGN KEY (tempat_id) REFERENCES tempat(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Status laporan: baru, diproses (= diterima admin), ditolak, selesai
ALTER TABLE laporan MODIFY status ENUM('baru','diproses','ditolak','selesai') NOT NULL DEFAULT 'baru';

-- 5. Email: pembatas pemberitahuan masuk dan tautan lupa kata sandi
ALTER TABLE users ADD COLUMN terakhir_email_login DATETIME NULL;

CREATE TABLE IF NOT EXISTS reset_password (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  token_hash  CHAR(64) NOT NULL UNIQUE,
  kedaluwarsa DATETIME NOT NULL,
  dipakai     TINYINT(1) NOT NULL DEFAULT 0,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
