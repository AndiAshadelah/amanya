<?php
require __DIR__ . '/includes/config.php';

if (pengguna()) {
    arahkan('profil.php');
}

$next  = tujuan_aman($_GET['next'] ?? $_POST['next'] ?? '');
$salah = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $sandi = (string) ($_POST['password'] ?? '');

    // Pembatasan sederhana: 5 kali salah -> tunggu 60 detik (per sesi browser).
    if (($_SESSION['kunci_sampai'] ?? 0) > time()) {
        $salah = 'Terlalu banyak percobaan. Tunggu sekitar satu menit lalu coba lagi.';
    } else {
        $st = db()->prepare('SELECT id, nama_lengkap, email, password, role, terakhir_email_login FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();

        // Akun tidak ada: tetap jalankan satu verifikasi palsu supaya waktu respons tidak membocorkan apakah email terdaftar.
        if ($u) {
            $cocok = sandi_cocok($sandi, (string) $u['password']);
        } else {
            password_verify($sandi, '$2y$10$8fdJ59bPKN6gaLGVPhRPlO0jVNfhFqCah0BXuPAfX2TpntGDywKUe');
            $cocok = false;
        }
        if (!$cocok) {
            $_SESSION['gagal'] = ($_SESSION['gagal'] ?? 0) + 1;
            if ($_SESSION['gagal'] >= 5) {
                $_SESSION['kunci_sampai'] = time() + 60;
                $_SESSION['gagal'] = 0;
            }
            $salah = 'Email atau kata sandi salah.';
        } else {
            session_regenerate_id(true);
            unset($_SESSION['gagal'], $_SESSION['kunci_sampai']);
            $_SESSION['uid'] = (int) $u['id'];
            // Akun dari versi lama masih berisi teks biasa: ubah jadi hash sekarang (kata sandinya tidak berubah).
            if (!sandi_sudah_hash((string) $u['password']) || password_needs_rehash((string) $u['password'], PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([sandi_hash($sandi), $u['id']]);
            }
            // Email pemberitahuan masuk (paling sering sekali per 30 menit per akun). Gagal kirim tidak menghalangi masuk.
            if (surat_aktif() && MAIL_NOTIF_MASUK) {
                $lama = $u['terakhir_email_login'] ? strtotime((string) $u['terakhir_email_login']) : 0;
                if (time() - $lama > 1800 && surat_masuk($u)) {
                    db()->prepare('UPDATE users SET terakhir_email_login = NOW() WHERE id = ?')->execute([$u['id']]);
                }
            }
            // Admin dan user memakai halaman masuk yang sama; admin diarahkan ke dasbor.
            if ($u['role'] === 'admin' && $next === '') {
                arahkan('admin/index.php');
            }
            arahkan($next !== '' ? $next : 'profil.php');
        }
    }
}

$judul = 'Masuk';
$aktif = 'profil';
require __DIR__ . '/includes/header.php';
?>
<div class="kartu form-kartu">
  <h1>Masuk</h1>
  <p>Masuk untuk membuka profil dan mengirim laporan. Admin juga masuk lewat halaman ini.</p>

  <?php if ($salah): ?>
    <div class="pesan" role="alert"><?= ikon('i-info') ?><p>Perhatian: <?= e($salah) ?></p></div>
  <?php endif; ?>

  <form method="post" action="<?= e(url('login.php')) ?>" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <div class="isian">
      <label for="email" class="suara">Email</label>
      <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
    </div>
    <div class="isian">
      <label for="password" class="suara">Kata sandi</label>
      <input type="password" id="password" name="password" autocomplete="current-password" required>
    </div>
    <div class="aksi-form">
      <button type="submit" class="tombol"><?= ikon('i-masuk') ?>Masuk</button>
      <a href="<?= e(url('daftar.php' . ($next !== '' ? '?next=' . rawurlencode($next) : ''))) ?>">Belum punya akun? Daftar</a>
    </div>
    <p style="margin:16px 0 0"><a href="<?= e(url('lupa.php')) ?>"><?= ikon('i-kunci') ?> Lupa kata sandi?</a></p>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
