<?php
require __DIR__ . '/includes/config.php';

if (pengguna()) {
    arahkan('profil.php');
}

$kirim = false;   // true setelah formulir dikirim (pesan yang sama ditampilkan, apa pun hasilnya)
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));

    // Pembatas per sesi browser: paling banyak 3 permintaan per 15 menit
    $_SESSION['lupa'] = array_values(array_filter($_SESSION['lupa'] ?? [], fn($w) => $w > time() - 900));
    if (count($_SESSION['lupa']) >= 3) {
        pesan('Terlalu banyak permintaan. Tunggu sekitar 15 menit lalu coba lagi.', 'error');
        arahkan('lupa.php');
    }
    $_SESSION['lupa'][] = time();

    if (filter_var($email, FILTER_VALIDATE_EMAIL) && !surat_aktif()) {
        // Email belum aktif: catat permintaan supaya admin bisa membuatkan tautan atur ulang (admin/sandi.php)
        $pdo = db();
        permintaan_sandi_siap($pdo);
        $st = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $st->execute([$email]);
        $uid = $st->fetchColumn();
        if ($uid) {
            $ada = $pdo->prepare('SELECT COUNT(*) FROM permintaan_sandi WHERE user_id = ? AND selesai = 0');
            $ada->execute([$uid]);
            if ((int) $ada->fetchColumn() === 0) {
                $pdo->prepare('INSERT INTO permintaan_sandi (user_id) VALUES (?)')->execute([$uid]);
            }
        }
    } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) && surat_aktif()) {
        $pdo = db();
        $st  = $pdo->prepare('SELECT id, nama_lengkap, email FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();
        if ($u) {
            // Pembatas per akun: paling banyak 3 tautan per jam (mencegah orang lain membanjiri email pemilik akun)
            $c = $pdo->prepare('SELECT COUNT(*) FROM reset_password WHERE user_id = ? AND created_at > (NOW() - INTERVAL 1 HOUR)');
            $c->execute([$u['id']]);
            if ((int) $c->fetchColumn() < 3) {
                $pdo->prepare('UPDATE reset_password SET dipakai = 1 WHERE user_id = ? AND dipakai = 0')->execute([$u['id']]);   // tautan lama hangus
                $token = bin2hex(random_bytes(32));
                $pdo->prepare('INSERT INTO reset_password (user_id, token_hash, kedaluwarsa) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))')
                    ->execute([$u['id'], hash('sha256', $token)]);   // yang disimpan hanya hash-nya
                surat_lupa_sandi($u, $token);
            }
        }
    }
    $kirim = true;
}

$judul = 'Lupa kata sandi';
$aktif = 'profil';
require __DIR__ . '/includes/header.php';
?>
<div class="kartu form-kartu">
  <h1>Lupa kata sandi</h1>
  <?php if (!surat_aktif() && $kirim): ?>
    <div class="pesan"><?= ikon('i-info') ?><p>Jika email tersebut terdaftar, permintaan Anda sudah diteruskan ke admin. Admin akan menghubungi Anda dan memberi tautan untuk membuat kata sandi baru. Tautan berlaku 1 jam dan hanya bisa dipakai sekali.</p></div>
    <p><a href="<?= e(url('login.php')) ?>"><?= ikon('i-kiri') ?> Kembali ke halaman masuk</a></p>
  <?php elseif (!surat_aktif()): ?>
    <p>Masukkan email akun Anda. Pengiriman email belum aktif di situs ini, jadi permintaan Anda akan diteruskan ke admin. Admin yang akan memberi tautan untuk membuat kata sandi baru. Kata sandi lama tidak pernah dikirim ke siapa pun.</p>
    <form method="post" action="<?= e(url('lupa.php')) ?>" novalidate>
      <?= csrf_field() ?>
      <div class="isian">
        <label for="email" class="suara">Email</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
      </div>
      <div class="aksi-form">
        <button type="submit" class="tombol"><?= ikon('i-surat') ?>Minta bantuan admin</button>
        <a href="<?= e(url('login.php')) ?>">Kembali ke halaman masuk</a>
      </div>
    </form>
  <?php elseif ($kirim): ?>
    <div class="pesan"><?= ikon('i-surat') ?><p>Jika email tersebut terdaftar, kami sudah mengirim tautan untuk membuat kata sandi baru. Tautan berlaku 1 jam. Periksa juga folder spam.</p></div>
    <p><a href="<?= e(url('login.php')) ?>"><?= ikon('i-kiri') ?> Kembali ke halaman masuk</a></p>
  <?php else: ?>
    <p>Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat kata sandi baru. Kata sandi lama tidak pernah dikirim lewat email.</p>
    <form method="post" action="<?= e(url('lupa.php')) ?>" novalidate>
      <?= csrf_field() ?>
      <div class="isian">
        <label for="email" class="suara">Email</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
      </div>
      <div class="aksi-form">
        <button type="submit" class="tombol"><?= ikon('i-surat') ?>Kirim tautan</button>
        <a href="<?= e(url('login.php')) ?>">Kembali ke halaman masuk</a>
      </div>
    </form>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
