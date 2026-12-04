<?php
require dirname(__DIR__) . '/includes/config.php';
$admin = wajib_admin();   // peran admin dicek di server, bukan hanya disembunyikan dari menu
$judul      = 'Dasbor admin';
$areaAdmin  = true;
$aktifAdmin = 'dasbor';

$pdo = db();
permintaan_sandi_siap($pdo);
$hitung = fn(string $sql) => (int) $pdo->query($sql)->fetchColumn();
$statistik = [
    ['i-tempat',  'Tempat',       $hitung('SELECT COUNT(*) FROM tempat'),                        'admin/tempat.php'],
    ['i-berita',  'Berita',       $hitung('SELECT COUNT(*) FROM berita'),                        'admin/berita.php'],
    ['i-bendera', 'Laporan baru', $hitung("SELECT COUNT(*) FROM laporan WHERE status = 'baru'"), 'admin/laporan.php'],
    ['i-kunci',   'Permintaan sandi', $hitung('SELECT COUNT(*) FROM permintaan_sandi WHERE selesai = 0'), 'admin/sandi.php'],
    ['i-profil',  'Pengguna',     $hitung("SELECT COUNT(*) FROM users WHERE role = 'user'"),     ''],
];

require dirname(__DIR__) . '/includes/header.php';
?>
<h1>Dasbor admin</h1>
<p>Selamat datang, <?= e($admin['nama_lengkap']) ?>. Dari sini Anda mengelola berita, tempat, dan laporan dari pengguna.</p>

<div class="statistik">
  <?php foreach ($statistik as [$ik, $label, $n, $href]): ?>
    <section class="kartu" aria-label="<?= e($label) ?>: <?= $n ?>">
      <?= ikon($ik) ?>
      <span class="angka"><?= $n ?></span>
      <p><?= e($label) ?></p>
      <?php if ($href !== ''): ?><a href="<?= e(url($href)) ?>">Kelola</a><?php endif; ?>
    </section>
  <?php endforeach; ?>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
