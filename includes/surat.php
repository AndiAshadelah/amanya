<?php
declare(strict_types=1);

/* Pengirim email AmanYa. Dipanggil dari fungsi.php. Pengaturan ada di email_config.php.
 * Kegagalan mengirim email TIDAK PERNAH membuat halaman error: fungsi hanya mengembalikan false. */

if (is_file(__DIR__ . '/email_config.php')) {
    require_once __DIR__ . '/email_config.php';
}
foreach (['MAIL_MODE' => 'mati', 'MAIL_DARI' => '', 'MAIL_NAMA' => 'AmanYa', 'SMTP_HOST' => '', 'SMTP_PORT' => 587,
          'SMTP_ENKRIPSI' => 'tls', 'SMTP_USER' => '', 'SMTP_PASS' => '', 'MAIL_URL_SITUS' => ''] as $k => $v) {
    if (!defined($k)) {
        define($k, $v);
    }
}

/** Apakah pengiriman email aktif? (mode 'log' dan 'smtp' dianggap aktif) */
function surat_aktif(): bool
{
    return in_array(MAIL_MODE, ['log', 'smtp'], true);
}

/** Alamat dasar situs untuk tautan di email. */
function surat_alamat_situs(): string
{
    if (MAIL_URL_SITUS !== '') {
        return rtrim(MAIL_URL_SITUS, '/');
    }
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (!preg_match('/^[A-Za-z0-9.\-]+(:\d{1,5})?$/', $host)) {
        $host = 'localhost';
    }
    return (!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $host . BASE_URL;
}

/** Waktu sekarang dalam WITA (Makassar), untuk isi email. */
function surat_waktu(): string
{
    return (new DateTime('now', new DateTimeZone('Asia/Makassar')))->format('d-m-Y H:i') . ' WITA';
}

function surat_catat(string $teks): void
{
    @file_put_contents(__DIR__ . '/surat.log', '[' . date('Y-m-d H:i:s') . '] ' . $teks . "\n", FILE_APPEND | LOCK_EX);
}

/** Pembungkus HTML sederhana (hanya warna palet AmanYa). */
function surat_html(string $judul, string $teks): string
{
    $isi = '';
    foreach (preg_split('/\R{2,}/', trim($teks)) ?: [] as $paragraf) {
        $isi .= '<p style="margin:0 0 14px">' . nl2br(preg_replace('~(https?://\S+)~', '<a href="$1" style="color:#1308C4">$1</a>', e($paragraf))) . '</p>';
    }
    return '<!DOCTYPE html><html lang="id"><body style="margin:0;background:#ffffff;color:#4D4659;font-family:Arial,sans-serif;font-size:16px;line-height:1.6">'
         . '<div style="max-width:560px;margin:0 auto;padding:24px">'
         . '<h1 style="font-family:Georgia,serif;color:#1308C4;font-size:24px;margin:0 0 6px">Aman<span style="color:#926F27">Ya</span></h1>'
         . '<h2 style="font-family:Georgia,serif;color:#1308C4;font-size:19px;margin:18px 0 12px">' . e($judul) . '</h2>'
         . $isi
         . '<hr style="border:0;border-top:1px solid #4D4659;margin:22px 0 10px">'
         . '<p style="font-size:13px;margin:0">Email otomatis dari AmanYa. Mohon tidak membalas email ini.</p>'
         . '</div></body></html>';
}

/**
 * Kirim satu email. $teks = isi polos (paragraf dipisah baris kosong).
 * Mengembalikan true jika berhasil (atau tercatat di mode 'log'), false jika dimatikan/gagal.
 */
function surat_kirim(string $ke, string $nama, string $subjek, string $teks): bool
{
    if (!surat_aktif() || !filter_var($ke, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $nama   = trim(preg_replace('/[\r\n]+/', ' ', $nama) ?? '');
    $subjek = trim(preg_replace('/[\r\n]+/', ' ', $subjek) ?? '');

    if (MAIL_MODE === 'log') {
        surat_catat("KE: $nama <$ke>\nSUBJEK: $subjek\n$teks\n----");
        return true;
    }

    // Pemutus sementara: jika SMTP baru saja gagal, jangan menahan halaman lagi selama 10 menit.
    $tanda = __DIR__ . '/surat.gagal';
    if (is_file($tanda) && (time() - (int) @filemtime($tanda)) < 600) {
        return false;
    }

    try {
        require_once __DIR__ . '/phpmailer/Exception.php';
        require_once __DIR__ . '/phpmailer/PHPMailer.php';
        require_once __DIR__ . '/phpmailer/SMTP.php';

        $m = new PHPMailer\PHPMailer\PHPMailer(true);
        $m->CharSet = 'UTF-8';
        $m->isSMTP();
        $m->Host    = SMTP_HOST;
        $m->Port    = (int) SMTP_PORT;
        $m->Timeout = 6;
        if (SMTP_USER !== '') {
            $m->SMTPAuth = true;
            $m->Username = SMTP_USER;
            $m->Password = SMTP_PASS;
        } else {
            $m->SMTPAuth    = false;
            $m->SMTPAutoTLS = false;
        }
        if (SMTP_ENKRIPSI === 'tls') {
            $m->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        } elseif (SMTP_ENKRIPSI === 'ssl') {
            $m->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        }
        $m->setFrom(MAIL_DARI, MAIL_NAMA);
        $m->addAddress($ke, $nama);
        $m->isHTML(true);
        $m->Subject = $subjek;
        $m->Body    = surat_html($subjek, $teks);
        $m->AltBody = $teks;
        $m->send();
        @unlink($tanda);
        return true;
    } catch (Throwable $e) {
        @file_put_contents($tanda, (string) time());
        surat_catat('GAGAL kirim ke ' . $ke . ': ' . $e->getMessage());   // tanpa kata sandi SMTP
        return false;
    }
}

/* ---------- Isi email ---------- */

/** Setelah daftar: info akun (kata sandi sengaja TIDAK dikirim lewat email). */
function surat_selamat_datang(array $u): bool
{
    return surat_kirim($u['email'], $u['nama_lengkap'], 'Selamat datang di AmanYa',
        "Halo {$u['nama_lengkap']},\n\nAkun AmanYa Anda sudah dibuat. Berikut informasi akun Anda:\n"
        . "Nama: {$u['nama_lengkap']}\nEmail: {$u['email']}\nPeran: Pengguna\nWaktu daftar: " . surat_waktu()
        . "\n\nDemi keamanan, kata sandi tidak pernah dikirim lewat email. Jika lupa kata sandi, gunakan menu \"Lupa kata sandi\" di halaman masuk.\n\n"
        . "Jika Anda tidak merasa mendaftar, abaikan email ini.");
}

/** Setiap masuk (dibatasi satu kali per 30 menit per akun oleh login.php). */
function surat_masuk(array $u): bool
{
    $ip = preg_replace('/[^0-9a-fA-F:.]/', '', (string) ($_SERVER['REMOTE_ADDR'] ?? '')) ?: 'tidak diketahui';
    return surat_kirim($u['email'], $u['nama_lengkap'], 'Akun AmanYa Anda baru saja masuk',
        "Halo {$u['nama_lengkap']},\n\nAkun AmanYa dengan email {$u['email']} baru saja masuk.\nWaktu: " . surat_waktu() . "\nAlamat IP: $ip"
        . "\n\nJika ini Anda, tidak perlu melakukan apa pun. Jika bukan Anda, segera ganti kata sandi lewat menu \"Lupa kata sandi\" di halaman masuk: "
        . surat_alamat_situs() . '/lupa.php');
}

/** Setelah laporan terkirim. */
function surat_laporan_terkirim(array $u, string $tempat, array $jenis, bool $lain, string $alasan): bool
{
    $daftar = $jenis;
    if ($lain) {
        $daftar[] = 'Yang lain';
    }
    return surat_kirim($u['email'], $u['nama_lengkap'], 'Laporan Anda sudah diterima sistem AmanYa',
        "Halo {$u['nama_lengkap']},\n\nTerima kasih, laporan Anda sudah kami terima.\nTempat: $tempat\nDilaporkan tidak cocok untuk: " . implode(', ', $daftar)
        . ($alasan !== '' ? "\nAlasan: $alasan" : '') . "\nStatus: Baru dikirim"
        . "\n\nAdmin akan memeriksa laporan ini. Anda bisa melihat statusnya kapan saja di menu Profil: " . surat_alamat_situs() . '/profil.php');
}

/** Saat admin mengubah status laporan: diproses (diterima), ditolak, atau selesai. */
function surat_status_laporan(array $u, string $tempat, string $status): bool
{
    $judul = [
        'diproses' => 'Laporan Anda sedang diproses',
        'ditolak'  => 'Laporan Anda tidak dapat diterima',
        'selesai'  => 'Laporan Anda sudah selesai ditangani',
    ][$status] ?? null;
    $isi = [
        'diproses' => 'Admin sudah menerima laporan Anda dan sedang memeriksanya.',
        'ditolak'  => 'Setelah diperiksa, admin belum dapat menerima laporan ini. Anda boleh mengirim laporan baru dengan keterangan yang lebih lengkap.',
        'selesai'  => 'Laporan Anda sudah ditangani dan informasi tempat sudah diperiksa. Terima kasih sudah membantu.',
    ][$status] ?? null;
    if ($judul === null || $isi === null) {
        return false;
    }
    return surat_kirim($u['email'], $u['nama_lengkap'], $judul,
        "Halo {$u['nama_lengkap']},\n\nPembaruan laporan Anda untuk tempat: $tempat\nStatus: " . ['diproses' => 'Diproses', 'ditolak' => 'Ditolak', 'selesai' => 'Selesai'][$status]
        . "\n\n$isi\n\nLihat daftar laporan Anda di menu Profil: " . surat_alamat_situs() . '/profil.php');
}

/** Tautan atur ulang kata sandi (berlaku 1 jam, sekali pakai). */
function surat_lupa_sandi(array $u, string $token): bool
{
    return surat_kirim($u['email'], $u['nama_lengkap'], 'Atur ulang kata sandi AmanYa',
        "Halo {$u['nama_lengkap']},\n\nKami menerima permintaan untuk mengatur ulang kata sandi akun AmanYa Anda. Buka tautan berikut untuk membuat kata sandi baru:\n\n"
        . surat_alamat_situs() . '/reset.php?token=' . $token
        . "\n\nTautan berlaku 1 jam dan hanya bisa dipakai satu kali. Jika Anda tidak meminta ini, abaikan email ini; kata sandi Anda tidak berubah.");
}

/** Setelah kata sandi diganti lewat tautan lupa kata sandi. */
function surat_sandi_diubah(array $u): bool
{
    return surat_kirim($u['email'], $u['nama_lengkap'], 'Kata sandi AmanYa Anda sudah diganti',
        "Halo {$u['nama_lengkap']},\n\nKata sandi akun AmanYa Anda baru saja diganti pada " . surat_waktu()
        . ".\n\nJika ini bukan Anda, segera atur ulang lewat menu \"Lupa kata sandi\": " . surat_alamat_situs() . '/lupa.php');
}
