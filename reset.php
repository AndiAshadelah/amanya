<?php
require __DIR__ . '/includes/config.php';

if (pengguna()) {
    arahkan('profil.php');
}

$pdo   = db();
$token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
$baris = null;
if (preg_match('/^[0-9a-f]{64}$/', $token)) {
    $st = $pdo->prepare('SELECT r.id, r.user_id, u.nama_lengkap, u.email
                         FROM reset_password r JOIN users u ON u.id = r.user_id
                         WHERE r.token_hash = ? AND r.dipakai = 0 AND r.kedaluwarsa > NOW()');
    $st->execute([hash('sha256', $token)]);
    $baris = $st->fetch() ?: null;
}

$galat = [];
if ($baris && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $sandi  = (string) ($_POST['password'] ?? '');
    $sandi2 = (string) ($_POST['password2'] ?? '');
    if (strlen($sandi) < 8) {
        $galat[] = 'Kata sandi minimal 8 karakter.';
    } elseif (strlen($sandi) > SANDI_MAKS_BYTE) {
        $galat[] = 'Kata sandi terlalu panjang (maksimal ' . SANDI_MAKS_BYTE . ' karakter).';
    }
    if ($sandi !== $sandi2) {
        $galat[] = 'Konfirmasi kata sandi tidak sama.';
    }
    if (!$galat) {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([sandi_hash($sandi), $baris['user_id']]);   // yang disimpan hanya hash
        $pdo->prepare('UPDATE reset_password SET dipakai = 1 WHERE user_id = ?')->execute([$baris['user_id']]);   // semua tautan akun ini hangus
        $pdo->commit();
        surat_sandi_diubah($baris);
        pesan('Kata sandi berhasil diganti. Silakan masuk dengan kata sandi baru.');
        arahkan('login.php');
    }
}

$judul = 'Kata sandi baru';
$aktif = 'profil';
require __DIR__ . '/includes/header.php';
?>
<div class="kartu form-kartu">
  <h1>Kata sandi baru</h1>
  <?php if (!$baris): ?>
    <div class="pesan" role="alert"><?= ikon('i-info') ?><p>Tautan ini tidak berlaku. Kemungkinan sudah dipakai, sudah lewat 1 jam, atau sudah diganti tautan yang lebih baru.</p></div>
    <p><a href="<?= e(url('lupa.php')) ?>"><?= ikon('i-kunci') ?> Minta tautan baru</a></p>
  <?php else: ?>
    <p>Halo <?= e($baris['nama_lengkap']) ?>, buat kata sandi baru untuk akun <?= e($baris['email']) ?>.</p>
    <?php if ($galat): ?>
      <div class="pesan" role="alert"><?= ikon('i-info') ?>
        <div><p>Perhatian, mohon periksa isian berikut:</p><ul>
          <?php foreach ($galat as $g): ?><li><?= e($g) ?></li><?php endforeach; ?>
        </ul></div>
      </div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('reset.php')) ?>" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="token" value="<?= e($token) ?>">
      <div class="isian">
        <label for="password" class="suara">Kata sandi baru (minimal 8 karakter)</label>
        <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>
      </div>
      <div class="isian">
        <label for="password2" class="suara">Ulangi kata sandi baru</label>
        <input type="password" id="password2" name="password2" autocomplete="new-password" minlength="8" required>
      </div>
      <div class="aksi-form">
        <button type="submit" class="tombol"><?= ikon('i-kunci') ?>Simpan kata sandi</button>
      </div>
    </form>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
