<?php
/* ============================================================
 * Pengaturan EMAIL AmanYa. File ini hanya dibaca oleh PHP (folder includes tidak bisa dibuka lewat browser).
 * Email dipakai untuk: info akun saat daftar dan masuk, konfirmasi dan status laporan, serta lupa kata sandi.
 *
 * MAIL_MODE:
 *   'mati' = tidak mengirim email apa pun (bawaan; situs tetap berjalan normal)
 *   'log'  = tidak mengirim, tetapi menulis isi email ke includes/surat.log (untuk uji coba di XAMPP)
 *   'smtp' = mengirim sungguhan lewat server SMTP di bawah
 *
 * Hosting gratis seperti InfinityFree tidak menyediakan fungsi mail() PHP, jadi pengiriman memakai
 * SMTP dari layanan email lain (contoh: Gmail dengan "Sandi aplikasi", Brevo, dll.). Baca PANDUAN.md.
 * ============================================================ */
define('MAIL_MODE', 'mati');

define('MAIL_DARI', 'akun-anda@gmail.com');   // alamat pengirim (biasanya sama dengan SMTP_USER)
define('MAIL_NAMA', 'AmanYa');

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_ENKRIPSI', 'tls');               // 'tls' (port 587), 'ssl' (port 465), atau '' (tanpa enkripsi)
define('SMTP_USER', '');                      // contoh: akun-anda@gmail.com
define('SMTP_PASS', '');                      // untuk Gmail: "Sandi aplikasi" 16 huruf, BUKAN sandi akun Google

/* Alamat situs untuk tautan di dalam email, tanpa garis miring di akhir. WAJIB diisi bila MAIL_MODE 'smtp',
 * contoh: 'https://amanya.site.je'. Jika kosong, alamat diambil dari permintaan browser (kurang aman). */
define('MAIL_URL_SITUS', '');
