<?php
require __DIR__ . '/includes/config.php';

if (pengguna()) {
    arahkan('profil.php');
}

$next   = tujuan_aman($_GET['next'] ?? $_POST['next'] ?? '');
$galat  = [];
$isi    = ['nama' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $isi['nama']  = trim((string) ($_POST['nama'] ?? ''));
    $isi['email'] = strtolower(trim((string) ($_POST['email'] ?? '')));
    $sandi  = (string) ($_POST['password'] ?? '');
    $sandi2 = (string) ($_POST['password2'] ?? '');

    if (mb_strlen($isi['nama']) < 2 || mb_strlen($isi['nama']) > 100) {
        $galat[] = 'Nama lengkap harus 2 sampai 100 karakter.';
    }
    if (!filter_var($isi['email'], FILTER_VALIDATE_EMAIL) || strlen($isi['email']) > 150) {
        $galat[] = 'Format email tidak valid.';
    }
    if (strlen($sandi) < 8) {
        $galat[] = 'Kata sandi minimal 8 karakter.';
    } elseif (strlen($sandi) > SANDI_MAKS_BYTE) {
        $galat[] = 'Kata sandi terlalu panjang (maksimal ' . SANDI_MAKS_BYTE . ' karakter).';
    }
    if ($sandi !== $sandi2) {
        $galat[] = 'Konfirmasi kata sandi tidak sama.';
    }

    if (!$galat) {
        $pdo = db();
        $ck  = $pdo->prepare('SELECT 1 FROM users WHERE email = ?');
        $ck->execute([$isi['email']]);
        if ($ck->fetch()) {
            $galat[] = 'Email ini sudah terdaftar. Silakan masuk.';
        } else {
            // Pendaftaran publik SELALU berperan "user". Admin tidak bisa dibuat dari sini.
            $pdo->prepare("INSERT INTO users (nama_lengkap, email, password, role) VALUES (?, ?, ?, 'user')")
                ->execute([$isi['nama'], $isi['email'], sandi_hash($sandi)]);   // yang disimpan hanya hash, bukan kata sandinya
            session_regenerate_id(true);
            $_SESSION['uid'] = (int) $pdo->lastInsertId();
            // Email info akun (tanpa kata sandi). Gagal kirim tidak menghalangi pendaftaran.
            $terkirim = surat_selamat_datang(['nama_lengkap' => $isi['nama'], 'email' => $isi['email']]);
            pesan('Akun berhasil dibuat. Selamat datang di AmanYa.' . ($terkirim ? ' Informasi akun sudah dikirim ke email Anda.' : ''));
            arahkan($next !== '' ? $next : 'profil.php');
        }
    }
}

$judul = 'Daftar';
$aktif = 'profil';
require __DIR__ . '/includes/header.php';
?>
<div class="kartu form-kartu">
  <h1>Daftar akun</h1>
  <p>Akun diperlukan untuk mengirim laporan. Kami hanya meminta data yang diperlukan.</p>

  <?php if ($galat): ?>
    <div class="pesan" role="alert"><?= ikon('i-info') ?>
      <div><p>Perhatian, mohon periksa isian berikut:</p><ul>
        <?php foreach ($galat as $g): ?><li><?= e($g) ?></li><?php endforeach; ?>
      </ul></div>
    </div>
  <?php endif; ?>

  <form method="post" action="<?= e(url('daftar.php')) ?>" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <div class="isian">
      <label for="nama" class="suara">Nama lengkap</label>
      <input type="text" id="nama" name="nama" value="<?= e($isi['nama']) ?>" maxlength="100" autocomplete="name" required>
    </div>
    <div class="isian">
      <label for="email" class="suara">Email</label>
      <input type="email" id="email" name="email" value="<?= e($isi['email']) ?>" maxlength="150" autocomplete="email" required>
    </div>
    <div class="isian">
      <label for="password" class="suara">Kata sandi (minimal 8 karakter)</label>
      <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>
    </div>
    <div class="isian">
      <label for="password2" class="suara">Ulangi kata sandi</label>
      <input type="password" id="password2" name="password2" autocomplete="new-password" minlength="8" required>
    </div>
    <div class="aksi-form">
      <button type="submit" class="tombol"><?= ikon('i-profil') ?>Daftar</button>
      <a href="<?= e(url('login.php' . ($next !== '' ? '?next=' . rawurlencode($next) : ''))) ?>">Sudah punya akun? Masuk</a>
    </div>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
