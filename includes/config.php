<?php
declare(strict_types=1);

/* ============================================================
 * PENGATURAN - ubah bagian ini sesuai komputer Anda
 * ============================================================ */
define('DB_HOST', 'localhost');
define('DB_NAME', 'amanya');
define('DB_USER', 'root');   // bawaan XAMPP
define('DB_PASS', '');       // bawaan XAMPP: kosong

define('NAMA_SITUS', 'AmanYa');


define('LOGO_SITUS', 'assets/img/logoamanya.png');

/* ============================================================
 * Di bawah ini tidak perlu diubah
 * ============================================================ */
define('ROOT_PATH', dirname(__DIR__));

// Alamat dasar otomatis, mis. "/amanya" jika folder ada di htdocs/amanya
$__doc  = isset($_SERVER['DOCUMENT_ROOT']) && $_SERVER['DOCUMENT_ROOT'] !== '' ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
$__root = realpath(ROOT_PATH);
$__doc  = $__doc ? rtrim(str_replace('\\', '/', $__doc), '/') : '';
$__root = $__root ? str_replace('\\', '/', $__root) : '';
define('BASE_URL', ($__doc !== '' && str_starts_with(strtolower($__root), strtolower($__doc)))
    ? substr($__root, strlen($__doc)) : '/amanya');
unset($__doc, $__root);

if (PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
    if (session_status() === PHP_SESSION_NONE) {
        session_name('amanya_sid');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => BASE_URL === '' ? '/' : BASE_URL,
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']),
        ]);
        session_start();
    }
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    try {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    } catch (PDOException $e) {
        http_response_code(500);
        exit('Database tidak bisa dihubungi. Pastikan MySQL di XAMPP sudah Start dan database.sql sudah di-import.');
    }
    return $pdo;
}

require __DIR__ . '/fungsi.php';
