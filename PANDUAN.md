# AmanYa (versi simpel) - panduan pemasangan di XAMPP

1. Salin folder `amanya` ke `C:\xampp\htdocs\amanya`.
2. Buka XAMPP Control Panel, tekan Start pada Apache dan MySQL.
3. Buka http://localhost/phpmyadmin > tab Import > pilih `database.sql` > Kirim.
   (File ini menghapus tabel lama lalu membuatnya ulang; jangan di-import ulang jika datamu sudah penting.)
4. Buat akun admin pertama lewat phpMyAdmin: buka database `amanya` > tabel `users` > Insert. Isi `nama_lengkap`, `email`,
   `password` (kata sandi yang nanti diketik saat masuk), dan `role` = `admin`. Kolom lain boleh dibiarkan.
   Saat admin pertama kali masuk, kata sandi itu otomatis diubah menjadi hash di database (kata sandinya tidak berubah).
5. Buka http://localhost/amanya/ . Admin masuk lewat halaman Masuk yang sama dengan user,
   lalu otomatis dibawa ke dasbor admin.

## Menambah gambar
- Di dasbor admin > Tempat atau Berita, pilih foto langsung lewat kolom "Foto" (maks. 2 MB per foto, JPG/PNG/WebP/GIF; tempat boleh sampai 8 foto).
- Selama kosong, tampil kotak "Gambar belum ditambahkan".

## Memperbarui situs yang SUDAH berjalan (versi 2)
1. Di phpMyAdmin pilih database situsmu > tab Import > pilih `migrasi_v2.sql` > Kirim. JALANKAN SEKALI SAJA (data lama tetap aman;
   jika dijalankan dua kali akan muncul pesan "Duplicate column", itu tidak merusak apa pun).
2. Upload isi zip ke hosting dan timpa berkas lama. JANGAN menimpa `includes/config.php` jika kamu mengubah pengaturan database/logo di dalamnya
   dan jangan menghapus foto yang sudah ada di `assets/img/`. Jika kamu pernah mengubah `header.php`, `footer.php`, `index.php`
   atau `style.css` sendiri, simpan salinannya dulu karena berkas itu ikut berubah.
3. Instal baru (bukan pembaruan): cukup import `database.sql` seperti langkah 3 di atas.

## Tema tampilan
- Di menu atas ada tombol "Tampilan berwarna" / "Tampilan ramah buta warna". Pilihan tersimpan di cookie browser (1 tahun).
- Tema 1 (ramah buta warna) hanya memakai 4 warna palet. Tema 2 (berwarna) bebas dan ada di `assets/css/tema-warna.css`.

## Kategori, koordinat, dan Google Maps
- Admin > Tempat: pilih Kategori, lalu isi Koordinat dengan satu isian `lintang, bujur`. Cara: buka Google Maps, klik kanan di lokasi,
  klik angka koordinat paling atas (tersalin), tempel. Contoh `-5.147000, 119.432000`.
- Tanpa koordinat, tempat tetap tampil tetapi tidak ikut urutan terdekat/terjauh.
- Tombol "Gunakan lokasi saya" butuh izin lokasi dari browser dan hanya jalan di https (atau localhost). Lokasi tidak disimpan.
- Tautan Google Maps berupa tautan yang membuka aplikasi/situs Google Maps, bukan peta tertanam.

## Email (lupa kata sandi, status laporan, laporan baru ke admin)
- Email yang dikirim: (1) tautan atur ulang kata sandi ke user yang lupa; (2) pemberitahuan ke user saat laporannya DIPROSES, DITOLAK, atau SELESAI;
  (3) pemberitahuan ke ADMIN setiap ada laporan baru; (4) konfirmasi laporan diterima dan sambutan pendaftaran ke user.
- Pengaturan dibaca dari variabel lingkungan (lihat `includes/email_config.php`): `MAIL_MODE`, `MAIL_DARI`, `MAIL_API_KEY`, `MAIL_URL_SITUS`, dst.
  Tanpa variabel itu `MAIL_MODE` = `mati` dan situs tetap berjalan normal. Langkah lengkap ada di `PANDUAN-HOSTING.md`.
- Uji coba di XAMPP tanpa mengirim email sungguhan: set `MAIL_MODE` = `log`, lalu lihat isi email di `includes/surat.log`.
- Kata sandi TIDAK pernah dikirim lewat email. Lupa kata sandi memakai tautan sekali pakai yang berlaku 1 jam.
- Penerima email admin: semua akun ber-role `admin` di database (maks. 5), atau alamat di `MAIL_ADMIN` bila diisi.

## Menambah logo
- Taruh file logo di `assets/img/`, lalu isi `LOGO_SITUS` di `includes/config.php`, contoh `'assets/img/logo.png'`.
- Logo tampil di samping tulisan AmanYa pada header, footer, dan ikon tab browser (admin juga). Selama kosong, tampil ruang kosong.

## Catatan
- Tema bawaan hanya memakai 4 warna: #ffffff, #926F27, #4D4659, #1308C4 (tanpa warna turunan). Pembeda antar bagian memakai garis dan ikon.
- Kata sandi disimpan sebagai HASH bcrypt (`password_hash`), jadi tidak bisa dibaca di phpMyAdmin. Akun dari versi lama yang masih berisi teks biasa
  otomatis diubah menjadi hash saat pemiliknya berhasil masuk. Panjang kata sandi 8 sampai 72 karakter.
- Jenis disabilitas (urut abjad): Buta, Buta Warna, Pengguna Kursi Roda, Penglihatan Terbatas, Tuli. Tambah atau ubah lewat tabel `jenis_disabilitas`.
- Data tempat dan berita di database.sql hanya CONTOH. Ganti dengan data hasil survei langsung.
- Suara memakai fitur bawaan browser (Web Speech API); suara bahasa Indonesia tergantung perangkat.
- Pengaturan database ada di includes/config.php (bawaan XAMPP: user root, sandi kosong).
