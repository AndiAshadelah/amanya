<?php
/* ============================================================
 * Pengaturan EMAIL AmanYa. File ini hanya dibaca oleh PHP (folder includes tidak bisa dibuka lewat browser).
 *
 * Semua nilai dibaca dari VARIABEL LINGKUNGAN (Environment Variables) hosting, jadi sandi dan kunci API
 * TIDAK perlu ditulis di file ini dan tidak ikut terkirim ke GitHub. Di XAMPP/hosting biasa tanpa variabel
 * lingkungan, ubah angka bawaan di sebelah kanan (setelah tanda ?:) atau pakai includes/email_config.local.php
 * (lihat PANDUAN-HOSTING.md).
 *
 * MAIL_MODE:
 *   'mati'   = tidak mengirim email apa pun (bawaan; situs tetap berjalan normal)
 *   'log'    = tidak mengirim, hanya menulis isi email ke includes/surat.log (uji coba di komputer sendiri)
 *   'brevo'  = kirim lewat API Brevo (HTTPS). DIREKOMENDASIKAN untuk hosting yang memblokir SMTP (mis. Railway paket gratis/Hobby)
 *   'resend' = kirim lewat API Resend (HTTPS). Butuh domain milik sendiri yang sudah diverifikasi di Resend
 *   'smtp'   = kirim lewat server SMTP (Gmail, dll.). Hanya jalan jika hosting mengizinkan koneksi SMTP keluar
 * ============================================================ */

/* Pengaturan lokal opsional (tidak ikut Git bila Anda memakai .gitignore bawaan). Boleh berisi define('MAIL_MODE', ...); dst. */
if (is_file(__DIR__ . '/email_config.local.php')) {
    require_once __DIR__ . '/email_config.local.php';
}

function _env(string $kunci, string $bawaan = ''): string
{
    $v = getenv($kunci);
    return ($v === false || $v === '') ? $bawaan : (string) $v;
}

foreach ([
    'MAIL_MODE'      => _env('MAIL_MODE', 'mati'),
    'MAIL_DARI'      => _env('MAIL_DARI', ''),           // alamat pengirim; untuk brevo/resend harus sudah diverifikasi di layanan itu
    'MAIL_NAMA'      => _env('MAIL_NAMA', 'AmanYa'),
    'MAIL_API_KEY'   => _env('MAIL_API_KEY', ''),        // kunci API Brevo atau Resend
    'MAIL_API_URL'   => _env('MAIL_API_URL', ''),        // hanya untuk uji coba (server tiruan); biarkan kosong
    'MAIL_ADMIN'     => _env('MAIL_ADMIN', ''),          // penerima email "ada laporan baru", pisahkan koma. Kosong = semua akun admin di database
    'MAIL_URL_SITUS' => _env('MAIL_URL_SITUS', ''),      // contoh: https://amanya.up.railway.app (tanpa garis miring di akhir)
    'SMTP_HOST'      => _env('SMTP_HOST', 'smtp.gmail.com'),
    'SMTP_PORT'      => (int) _env('SMTP_PORT', '587'),
    'SMTP_ENKRIPSI'  => _env('SMTP_ENKRIPSI', 'tls'),    // 'tls' (587), 'ssl' (465), atau '' (tanpa enkripsi)
    'SMTP_USER'      => _env('SMTP_USER', ''),
    'SMTP_PASS'      => _env('SMTP_PASS', ''),           // Gmail: "Sandi aplikasi" 16 huruf, BUKAN sandi akun Google
] as $k => $v) {
    if (!defined($k)) {
        define($k, $v);
    }
}
/* Email "akun Anda baru saja masuk" memakai jatah email setiap login; matikan bawaan. Nyalakan dengan MAIL_NOTIF_MASUK=1 */
if (!defined('MAIL_NOTIF_MASUK')) {
    define('MAIL_NOTIF_MASUK', _env('MAIL_NOTIF_MASUK', '0') === '1');
}
