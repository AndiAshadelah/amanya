-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 28 Nov 2026 pada 05.04
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `amanya`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `berita`
--

CREATE TABLE `berita` (
  `id` int(10) UNSIGNED NOT NULL,
  `judul` varchar(200) NOT NULL,
  `ringkasan` varchar(300) NOT NULL,
  `isi` mediumtext NOT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `tanggal` date NOT NULL,
  `penulis_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `berita`
--

INSERT INTO `berita` (`id`, `judul`, `ringkasan`, `isi`, `gambar`, `tanggal`, `penulis_id`, `created_at`) VALUES
(1, 'Tak Sekadar Festival Sastra, MIWF 2026 Buka Ruang bagi Komunitas Disabilitas', 'MIWF 2026 Dorong Kesetaraan Akses melalui Kolaborasi Komunitas Disabilitas pada Jejaring Komunitas', 'Makassar International Writers Festival (MIWF) 2026 kembali menghadirkan ruang literasi yang terbuka bagi berbagai kalangan masyarakat, termasuk komunitas penyandang disabilitas. Mengusung tema “Re-co-ordinate”, festival yang berlangsung pada 14–17 Mei 2026 di Benteng Rotterdam, Makassar, ini berupaya menciptakan ruang pertemuan, pertukaran gagasan, dan ekspresi yang dapat diakses oleh semua orang.\r\n\r\nKomitmen inklusivitas tersebut diwujudkan melalui kolaborasi dengan berbagai komunitas dan lembaga yang bergerak dalam isu disabilitas. Salah satu bentuk dukungannya adalah dengan melibatkan 12 juru bahasa isyarat untuk membantu pengunjung Tuli mengakses rangkaian kegiatan. Selain itu, MIWF juga menghadirkan relawan pendamping yang memberikan deskripsi secara langsung kepada pengunjung buta agar mereka dapat memahami situasi dan aktivitas yang berlangsung selama festival.\r\n\r\nTidak hanya menyediakan akses terhadap kegiatan, MIWF 2026 turut menghadirkan program yang mengangkat perspektif dan pengalaman penyandang disabilitas. Di antaranya adalah pameran Setara BerSUARA: Kota Kita yang memberikan ruang bagi penyandang disabilitas untuk menyampaikan aspirasi mengenai aksesibilitas dan pembangunan kota yang inklusif. Terdapat pula kelas interaktif mengenai audio description yang memperkenalkan cara menyampaikan informasi visual agar dapat diakses oleh pengunjung buta.\r\n\r\nKeterlibatan komunitas disabilitas dalam MIWF 2026 menunjukkan bahwa festival literasi tidak hanya menjadi ruang untuk membaca, menulis, dan bertukar pikiran, tetapi juga menjadi wadah untuk membangun kesadaran, memperjuangkan kesetaraan, serta menghargai keberagaman pengalaman manusia.\r\n\r\nMelalui penyelenggaraan ini, MIWF 2026 mengingatkan bahwa akses terhadap literasi, seni, dan kebudayaan merupakan hak setiap orang. Inklusivitas bukan sekadar menyediakan fasilitas, melainkan memastikan setiap individu memiliki kesempatan yang setara untuk hadir, berpartisipasi, dan menyuarakan gagasannya.', 'assets/img/beritamiwf.jpg', '2026-11-28', NULL, '2026-11-21 04:20:06'),
(2, 'Cafe Tulus Hadir dengan Membawa Konsep Bahasa Isyarat', 'Lebih dari Sekadar Kafe, Cafe Tulus Hadirkan Pengalaman Berkomunikasi dengan Bahasa Isyarat bersama Teman Tuli.', 'Cafe Tulus hadir sebagai salah satu tempat usaha yang mengusung konsep inklusivitas melalui penggunaan bahasa isyarat dalam aktivitas pelayanan dan interaksi dengan pelanggan. Kehadirannya memberikan pengalaman berbeda bagi pengunjung sekaligus membuka ruang interaksi yang lebih luas antara masyarakat umum dan komunitas Tuli.\r\n\r\nMenghadirkan pekerja Tuli sebagai bagian dari lingkungan kerjanya, Cafe Tulus mendorong terciptanya komunikasi yang tidak hanya bergantung pada bahasa lisan. Pengunjung juga diperkenalkan dengan bahasa isyarat, termasuk melalui panduan alfabet bahasa isyarat yang dapat membantu mereka berkomunikasi dengan para pekerja.\r\n\r\nKonsep ini tidak sekadar menjadi ciri khas sebuah kafe, tetapi juga merupakan bentuk dukungan terhadap kesempatan kerja yang inklusif bagi penyandang disabilitas. Selain menikmati hidangan, pengunjung dapat memperoleh pengalaman baru dalam memahami cara berkomunikasi yang berbeda serta meningkatkan kesadaran mengenai pentingnya kesetaraan dalam kehidupan sosial.\r\n\r\nKehadiran Cafe Tulus menjadi salah satu contoh bahwa lingkungan usaha dapat dibangun dengan memperhatikan keberagaman dan kebutuhan setiap individu. Melalui konsep yang diusungnya, Cafe Tulus turut mengajak masyarakat untuk mengenal bahasa isyarat dan menciptakan ruang interaksi yang lebih terbuka, setara, dan inklusif.', 'assets/img/beritatulus.jpg', '2026-11-25', NULL, '2026-11-21 04:20:06'),
(3, 'AmanYa, Website Informasi Mengenai Tempat Disabilitas Telah Berhasil dipublikasikan', 'Website AmanYa telah resmi dipublikasikan, dengan mengangkat topik pemberitahuan informasi mengenai tempat disabilitas.', 'Website AmanYa resmi dipublikasikan sebagai platform informasi yang membantu masyarakat menemukan tempat-tempat dengan fasilitas aksesibilitas bagi penyandang disabilitas. Kehadiran website ini diharapkan dapat mempermudah masyarakat dalam memperoleh informasi mengenai aksesibilitas berbagai fasilitas publik, mulai dari tempat wisata, pusat perbelanjaan, kafe, hingga tempat makan.\r\n\r\nAmanYa dikembangkan dengan memperhatikan kebutuhan lima kategori pengguna, yaitu Tuli, buta warna, pengguna kursi roda, buta, dan individu dengan penglihatan terbatas (low vision). Melalui informasi yang disajikan, pengguna dapat mengetahui ketersediaan fasilitas pendukung di suatu tempat sebelum memutuskan untuk berkunjung.\r\n\r\nTidak hanya menjadi sumber informasi, AmanYa juga diharapkan dapat meningkatkan kesadaran masyarakat dan pengelola tempat usaha mengenai pentingnya menciptakan lingkungan yang inklusif dan mudah diakses oleh semua orang. Dengan demikian, keterbatasan akses terhadap informasi maupun fasilitas tidak lagi menjadi penghalang bagi penyandang disabilitas untuk menikmati ruang publik.\r\n\r\nPublikasi AmanYa menjadi langkah awal dalam mendukung terwujudnya lingkungan yang lebih inklusif, khususnya di Kota Makassar. Melalui pengembangan platform ini, diharapkan semakin banyak tempat publik yang memperhatikan kebutuhan aksesibilitas sehingga setiap orang memiliki kesempatan yang sama untuk beraktivitas, berkunjung, dan menikmati berbagai fasilitas yang tersedia.', 'assets/img/logoamanya.png', '2026-11-21', NULL, '2026-11-21 04:20:06'),
(4, 'AksesHUB, Komunitas di Makassar yang Dorong Inklusi dan Pemberdayaan Penyandang Disabilitas', 'Komunitas yang Menampung Para Teman Disabilitas di Makassar untuk Mendukung dan Memberikan Akses yang Setara', 'AksesHUB hadir sebagai komunitas berbasis sosial di Kota Makassar yang berfokus pada peningkatan inklusi sosial dan pemberdayaan penyandang disabilitas. Mengusung semangat “From Access to Ability”, AksesHUB berupaya membuka lebih banyak kesempatan bagi penyandang disabilitas untuk mengembangkan potensi, meningkatkan kapasitas diri, serta memperoleh akses yang setara dalam berbagai aspek kehidupan.\r\n\r\nMelalui berbagai upaya pengembangan kapasitas, AksesHUB memberikan perhatian terhadap peningkatan keterampilan dan perluasan kesempatan kerja bagi penyandang disabilitas. Program yang dijalankan mencakup kegiatan pelatihan, pendampingan, serta penguatan jejaring dengan berbagai pihak untuk membantu menghubungkan pencari kerja penyandang disabilitas dengan peluang pekerjaan yang tersedia.\r\n\r\nSalah satu fokus penting AksesHUB adalah menciptakan lingkungan yang tidak hanya memberikan akses, tetapi juga mendukung kemandirian dan kemampuan setiap individu. Hal ini diwujudkan melalui berbagai kegiatan pemberdayaan yang mendorong penyandang disabilitas agar memiliki kesempatan untuk berpartisipasi secara aktif dalam masyarakat dan dunia kerja.\r\n\r\nKepemimpinan Fadhilah Nuryanda Yasin sebagai Direktur AksesHUB turut menjadi bagian dari gerakan ini. Melalui berbagai program pelatihan dan pendampingan, AksesHUB telah memfasilitasi sekitar 100 penyandang disabilitas, dengan setidaknya tiga peserta berhasil memperoleh pekerjaan sebagai salah satu hasil nyata dari upaya pemberdayaan tersebut.\r\n\r\nKehadiran AksesHUB menjadi salah satu bentuk kontribusi komunitas dalam mendorong terwujudnya Makassar yang lebih inklusif. Sebab, kesetaraan bukan hanya tentang memberikan kesempatan untuk mengakses fasilitas, tetapi juga memastikan setiap individu memiliki ruang untuk berkembang, berkarya, dan menunjukkan kemampuannya tanpa dibatasi oleh kondisi disabilitas.', 'assets/img/beritaakseshub.jpg', '2026-11-27', 1, '2026-11-27 05:40:31');

-- --------------------------------------------------------

--
-- Struktur dari tabel `jenis_disabilitas`
--

CREATE TABLE `jenis_disabilitas` (
  `id` int(10) UNSIGNED NOT NULL,
  `kode` varchar(30) NOT NULL,
  `nama` varchar(80) NOT NULL,
  `ikon` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `jenis_disabilitas`
--

INSERT INTO `jenis_disabilitas` (`id`, `kode`, `nama`, `ikon`) VALUES
(1, 'buta', 'Buta', 'i-mata-coret'),
(2, 'butawarna', 'Buta Warna', 'i-warna'),
(3, 'kursiroda', 'Pengguna Kursi Roda', 'i-kursi-roda'),
(4, 'penglihatan', 'Penglihatan Terbatas', 'i-mata'),
(5, 'tuli', 'Tuli', 'i-telinga');

-- --------------------------------------------------------

--
-- Struktur dari tabel `kota`
--

CREATE TABLE `kota` (
  `id` int(10) UNSIGNED NOT NULL,
  `nama` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `kota`
--

INSERT INTO `kota` (`id`, `nama`) VALUES
(1, 'Makassar');

-- --------------------------------------------------------

--
-- Struktur dari tabel `laporan`
--

CREATE TABLE `laporan` (
  `id` int(10) UNSIGNED NOT NULL,
  `tempat_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `yang_lain` tinyint(1) NOT NULL DEFAULT 0,
  `alasan` text NOT NULL,
  `status` enum('baru','diproses','selesai') NOT NULL DEFAULT 'baru',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `laporan`
--

INSERT INTO `laporan` (`id`, `tempat_id`, `user_id`, `yang_lain`, `alasan`, `status`, `created_at`) VALUES
(1, 1, 1, 0, '', 'baru', '2026-11-27 10:39:06');

-- --------------------------------------------------------

--
-- Struktur dari tabel `laporan_disabilitas`
--

CREATE TABLE `laporan_disabilitas` (
  `laporan_id` int(10) UNSIGNED NOT NULL,
  `disabilitas_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `laporan_disabilitas`
--

INSERT INTO `laporan_disabilitas` (`laporan_id`, `disabilitas_id`) VALUES
(1, 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `tempat`
--

CREATE TABLE `tempat` (
  `id` int(10) UNSIGNED NOT NULL,
  `nama` varchar(150) NOT NULL,
  `kota_id` int(10) UNSIGNED NOT NULL,
  `alamat` varchar(255) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `gambar` text DEFAULT NULL,
  `terakhir_diverifikasi` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `tempat`
--

INSERT INTO `tempat` (`id`, `nama`, `kota_id`, `alamat`, `deskripsi`, `gambar`, `terakhir_diverifikasi`, `created_at`) VALUES
(1, 'Balai Besar Kekarantinaan Kesehatan Makassar', 1, 'Jl. Bandara Sultan Hasanuddin Makassar', 'Tempat Unit Pelaksana Teknis (UPT) di bawah Kementerian Kesehatan Republik Indonesia yang bertugas mencegah keluar atau masuknya penyakit dan faktor risiko kesehatan di pintu masuk negara (pelabuhan, bandar udara, dan pos lintas batas negara).', 'assets/img/tempatbbkk.jpg', NULL, '2026-11-21 04:20:05'),
(2, 'Taman Arkeologi Leang-Leang', 1, 'Kelurahan Leang-Leang Kecamatan Bantimurung Kab.Maros', 'Kawasan cagar budaya dan wisata edukasi prasejarah. Memiliki gugusan gua di kawasan karst Maros-Pangkep yang menyimpan lukisan dinding purba dan peninggalan manusia prasejarah.', 'assets/img/tempatleang.jpeg', NULL, '2026-11-21 04:20:05'),
(3, 'Benteng Rotterdam', 1, 'Jl. Ujung Pandang No. 1', 'Benteng bersejarah di Kota Makassar, Sulawesi Selatan, yang awalnya dibangun pada abad ke-16 sebagai benteng Kerajaan Gowa-Tallo sebelum dibangun ulang oleh VOC Belanda pada abad ke-17.', 'assets/img/tempatrotterdam.jpg', NULL, '2026-11-21 04:20:05'),
(4, 'Anjungan Pantai Losari', 1, 'Jl. Penghibur', 'Ruang publik tepian laut dan ikon wisata utama. Kawasan ini berfungsi sebagai tempat bersantai, menikmati pemandangan laut serta matahari terbenam, dan menjadi bagian dari kawasan anjungan yang merepresentasikan empat etnis utama Sulawesi Selatan (Bugis, Makassar, Toraja, dan Mandar).', 'assets/img/tempatlosari.jpg', NULL, '2026-11-27 04:58:14'),
(5, 'Cafe Tulus', 1, 'Jl. Ujung Bori No. 10', 'Kafe inklusi yang memberdayakan teman-teman tuli sebagai tenaga kerja, mulai dari barista, koki, hingga pelayan. Menggunakan bahasa isyarat (seperti Bisindo) dengan bantuan panduan huruf atau banner yang disediakan.', 'assets/img/tempattulus.jpg', NULL, '2026-11-27 05:08:01'),
(6, 'Riesco', 1, 'Jl. Wahab Taru No. 28', 'Kafe dan tempat makan yang dikenal dengan menu berbasis nabati (vegetarian dan vegan), kopi, serta berbagai hidangan mi dan nasi.', 'assets/img/tempatriesco.jpg', NULL, '2026-11-27 05:14:12');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tempat_disabilitas`
--

CREATE TABLE `tempat_disabilitas` (
  `tempat_id` int(10) UNSIGNED NOT NULL,
  `disabilitas_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `tempat_disabilitas`
--

INSERT INTO `tempat_disabilitas` (`tempat_id`, `disabilitas_id`) VALUES
(1, 1),
(1, 2),
(1, 3),
(1, 4),
(1, 5),
(2, 3),
(2, 5),
(3, 3),
(3, 5),
(4, 3),
(5, 5),
(6, 3);

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `nama_lengkap`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'Trixie Versi Admin', 'trixiechinara588@gmail.com', '$2y$10$WsQY69pTVAFR8PzUlcTLquVLTqagSAVbiZz1zqR4qlXPjpzXfUVgK', 'admin', '2026-11-27 04:36:05');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `berita`
--
ALTER TABLE `berita`
  ADD PRIMARY KEY (`id`),
  ADD KEY `penulis_id` (`penulis_id`);

--
-- Indeks untuk tabel `jenis_disabilitas`
--
ALTER TABLE `jenis_disabilitas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode` (`kode`);

--
-- Indeks untuk tabel `kota`
--
ALTER TABLE `kota`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nama` (`nama`);

--
-- Indeks untuk tabel `laporan`
--
ALTER TABLE `laporan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tempat_id` (`tempat_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `laporan_disabilitas`
--
ALTER TABLE `laporan_disabilitas`
  ADD PRIMARY KEY (`laporan_id`,`disabilitas_id`),
  ADD KEY `disabilitas_id` (`disabilitas_id`);

--
-- Indeks untuk tabel `tempat`
--
ALTER TABLE `tempat`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kota_id` (`kota_id`);

--
-- Indeks untuk tabel `tempat_disabilitas`
--
ALTER TABLE `tempat_disabilitas`
  ADD PRIMARY KEY (`tempat_id`,`disabilitas_id`),
  ADD KEY `disabilitas_id` (`disabilitas_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `berita`
--
ALTER TABLE `berita`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `jenis_disabilitas`
--
ALTER TABLE `jenis_disabilitas`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `kota`
--
ALTER TABLE `kota`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `laporan`
--
ALTER TABLE `laporan`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `tempat`
--
ALTER TABLE `tempat`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `berita`
--
ALTER TABLE `berita`
  ADD CONSTRAINT `berita_ibfk_1` FOREIGN KEY (`penulis_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `laporan`
--
ALTER TABLE `laporan`
  ADD CONSTRAINT `laporan_ibfk_1` FOREIGN KEY (`tempat_id`) REFERENCES `tempat` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `laporan_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `laporan_disabilitas`
--
ALTER TABLE `laporan_disabilitas`
  ADD CONSTRAINT `laporan_disabilitas_ibfk_1` FOREIGN KEY (`laporan_id`) REFERENCES `laporan` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `laporan_disabilitas_ibfk_2` FOREIGN KEY (`disabilitas_id`) REFERENCES `jenis_disabilitas` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tempat`
--
ALTER TABLE `tempat`
  ADD CONSTRAINT `tempat_ibfk_1` FOREIGN KEY (`kota_id`) REFERENCES `kota` (`id`);

--
-- Ketidakleluasaan untuk tabel `tempat_disabilitas`
--
ALTER TABLE `tempat_disabilitas`
  ADD CONSTRAINT `tempat_disabilitas_ibfk_1` FOREIGN KEY (`tempat_id`) REFERENCES `tempat` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `tempat_disabilitas_ibfk_2` FOREIGN KEY (`disabilitas_id`) REFERENCES `jenis_disabilitas` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- ============================================================
-- AmanYa versi 2: tambahan struktur (data lama tetap). Ikut terjalankan saat Import.
-- ============================================================
-- ============================================================
-- AmanYa - MIGRASI ke versi 2 (data lama TIDAK dihapus)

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

-- Kategori untuk tempat yang sudah ada (bisa diubah di Admin > Tempat). Koordinat diisi lewat Admin > Tempat.
UPDATE tempat SET kategori_id = (SELECT id FROM kategori_tempat WHERE kode='kesehatan') WHERE id = 1;
UPDATE tempat SET kategori_id = (SELECT id FROM kategori_tempat WHERE kode='taman')     WHERE id IN (2,3,4);
UPDATE tempat SET kategori_id = (SELECT id FROM kategori_tempat WHERE kode='makan')     WHERE id IN (5,6);
