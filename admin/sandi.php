<?php
require dirname(__DIR__) . '/includes/config.php';
$admin = wajib_admin();
$pdo   = db();
permintaan_sandi_siap($pdo);

$tautan = '';      // tautan atur ulang yang baru dibuat (hanya tampil sekali, tidak disimpan di database)
$untuk  = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $aksi = (string) ($_POST['aksi'] ?? '');
    $uid  = (int) ($_POST['user_id'] ?? 0);

    if ($aksi === 'tutup') {
        $pdo->prepare('UPDATE permintaan_sandi SET selesai = 1 WHERE user_id = ?')->execute([$uid]);
        pesan('Permintaan ditutup.');
        arahkan('admin/sandi.php');
    }

    if ($aksi === 'buat') {
        $st = $pdo->prepare('SELECT id, nama_lengkap, email FROM users WHERE id = ?');
        $st->execute([$uid]);
        $untuk = $st->fetch() ?: null;
        if ($untuk) {
            $pdo->prepare('UPDATE reset_password SET dipakai = 1 WHERE user_id = ? AND dipakai = 0')->execute([$uid]);   // tautan lama hangus
            $token = bin2hex(random_bytes(32));
            $pdo->prepare('INSERT INTO reset_password (user_id, token_hash, kedaluwarsa) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))')
                ->execute([$uid, hash('sha256', $token)]);   // yang disimpan hanya hash-nya
            $pdo->prepare('UPDATE permintaan_sandi SET selesai = 1 WHERE user_id = ?')->execute([$uid]);
            $tautan = surat_alamat_situs() . '/reset.php?token=' . $token;
        } else {
            pesan('Akun tidak ditemukan.', 'error');
            arahkan('admin/sandi.php');
        }
    }
}

/* Permintaan yang masuk (satu baris per akun) */
$minta = $pdo->query("SELECT u.id, u.nama_lengkap, u.email, MAX(p.created_at) AS waktu
                      FROM permintaan_sandi p JOIN users u ON u.id = p.user_id
                      WHERE p.selesai = 0 GROUP BY u.id, u.nama_lengkap, u.email ORDER BY waktu DESC")->fetchAll();

/* Cari akun (untuk pengguna yang menghubungi admin lewat cara lain) */
$cari = trim((string) ($_GET['cari'] ?? ''));
$hasil = [];
if ($cari !== '') {
    $q = $pdo->prepare('SELECT id, nama_lengkap, email FROM users WHERE email LIKE ? OR nama_lengkap LIKE ? ORDER BY nama_lengkap LIMIT 20');
    $like = '%' . addcslashes($cari, '%_\\') . '%';
    $q->execute([$like, $like]);
    $hasil = $q->fetchAll();
}

$judul      = 'Kata sandi pengguna';
$areaAdmin  = true;
$aktifAdmin = 'sandi';
require dirname(__DIR__) . '/includes/header.php';

/** Tombol "Buat tautan" untuk satu akun. */
$formBuat = function (array $u): string {
    return '<form method="post" action="' . e(url('admin/sandi.php')) . '" class="aksi">'
         . csrf_field()
         . '<input type="hidden" name="aksi" value="buat"><input type="hidden" name="user_id" value="' . (int) $u['id'] . '">'
         . '<button type="submit" class="tombol kecil">' . ikon('i-kunci') . 'Buat tautan atur ulang<span class="sr-only"> untuk ' . e($u['nama_lengkap']) . '</span></button></form>';
};
?>
<h1>Kata sandi pengguna</h1>
<p>Bantu pengguna yang lupa kata sandi. Buat tautan atur ulang, lalu kirim ke pengguna lewat cara yang Anda percaya (misalnya WhatsApp). Pastikan dulu orang yang meminta memang pemilik akun.</p>

<?php if ($tautan !== ''): ?>
  <section class="kartu" aria-labelledby="judul-tautan" style="margin-bottom:26px">
    <h2 id="judul-tautan">Tautan untuk <?= e($untuk['nama_lengkap']) ?></h2>
    <p>Salin tautan ini dan kirim ke <?= e($untuk['email']) ?>. Tautan berlaku <strong>1 jam</strong>, hanya bisa dipakai sekali, dan <strong>tidak akan ditampilkan lagi</strong> setelah halaman ini ditutup.</p>
    <div class="isian">
      <label for="tautan" class="suara">Tautan atur ulang kata sandi</label>
      <input type="text" id="tautan" value="<?= e($tautan) ?>" readonly onfocus="this.select()">
    </div>
  </section>
<?php endif; ?>

<h2>Permintaan masuk</h2>
<?php if (!$minta): ?>
  <div class="pesan"><?= ikon('i-info') ?><p>Belum ada permintaan atur ulang kata sandi.</p></div>
<?php else: ?>
<div class="tabel-bungkus">
  <table>
    <caption class="sr-only">Daftar permintaan atur ulang kata sandi</caption>
    <thead><tr><th scope="col">Pengguna</th><th scope="col">Email</th><th scope="col">Waktu</th><th scope="col">Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($minta as $r): ?>
      <tr>
        <td><strong><?= e($r['nama_lengkap']) ?></strong></td>
        <td><?= e($r['email']) ?></td>
        <td><?= e(tgl_id($r['waktu'])) ?></td>
        <td>
          <?= $formBuat($r) ?>
          <form method="post" action="<?= e(url('admin/sandi.php')) ?>" class="aksi" style="margin-top:8px">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="tutup">
            <input type="hidden" name="user_id" value="<?= (int) $r['id'] ?>">
            <button type="submit" class="tombol kecil polos"><?= ikon('i-hapus') ?>Tutup permintaan<span class="sr-only"> dari <?= e($r['nama_lengkap']) ?></span></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<h2 style="margin-top:34px">Cari akun</h2>
<form class="kartu saring" method="get" action="<?= e(url('admin/sandi.php')) ?>">
  <div class="isian">
    <label for="cari" class="suara">Nama atau email pengguna</label>
    <input type="search" id="cari" name="cari" value="<?= e($cari) ?>" placeholder="Nama atau email">
  </div>
  <button type="submit" class="tombol"><?= ikon('i-saring') ?>Cari</button>
</form>
<?php if ($cari !== ''): ?>
  <?php if (!$hasil): ?>
    <div class="pesan"><?= ikon('i-info') ?><p>Tidak ada akun yang cocok.</p></div>
  <?php else: ?>
  <div class="tabel-bungkus">
    <table>
      <caption class="sr-only">Hasil pencarian akun</caption>
      <thead><tr><th scope="col">Pengguna</th><th scope="col">Email</th><th scope="col">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($hasil as $r): ?>
        <tr><td><strong><?= e($r['nama_lengkap']) ?></strong></td><td><?= e($r['email']) ?></td><td><?= $formBuat($r) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
<?php endif; ?>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
