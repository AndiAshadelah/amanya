<?php
require __DIR__ . '/includes/config.php';

// Keluar hanya lewat POST + token CSRF (tombol "Keluar" di halaman Profil).
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    arahkan('index.php');
}
csrf_cek();

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

session_start();            // sesi baru hanya untuk pesan singkat
pesan('Anda sudah keluar.');
arahkan('index.php');
