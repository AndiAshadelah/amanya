<?php
/* Menyimpan pilihan tampilan (tema) pengunjung di cookie, lalu kembali ke halaman sebelumnya. */
require __DIR__ . '/includes/config.php';

$pilih = (string) ($_GET['pakai'] ?? '');
if (isset(TEMA_DAFTAR[$pilih])) {
    setcookie('amanya_tema', $pilih, [
        'expires'  => time() + 60 * 60 * 24 * 365,
        'path'     => BASE_URL === '' ? '/' : BASE_URL,
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}
$kembali = tujuan_aman($_GET['kembali'] ?? '');
arahkan($kembali !== '' ? $kembali : 'index.php');
