<?php
require __DIR__ . '/includes/config.php';
$aktif = 'berita';

$id = (int) ($_GET['id'] ?? 0);
$st = db()->prepare('SELECT b.*, u.nama_lengkap AS penulis FROM berita b LEFT JOIN users u ON u.id = b.penulis_id WHERE b.id = ?');
$st->execute([$id]);
$b = $st->fetch();

if (!$b) {
    http_response_code(404);
    $judul = 'Berita tidak ditemukan';
    require __DIR__ . '/includes/header.php';
    echo '<h1>Berita tidak ditemukan</h1><p>Berita yang Anda cari tidak ada atau sudah dihapus.</p>';
    echo '<a class="tombol" href="' . e(url('berita.php')) . '">' . ikon('i-kiri') . 'Kembali ke Berita</a>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$judul  = $b['judul'];
$path   = (string) ($b['gambar'] ?? '');
$gambar = ($path !== '' && gambar_valid($path)) ? tag_gambar($path, 'Gambar berita: ' . $b['judul']) : kotak_kosong();
$paragraf = preg_split('/\R{2,}/', trim($b['isi'])) ?: [];

require __DIR__ . '/includes/header.php';
?>
<article class="artikel">
  <p data-tanpa-suara><a href="<?= e(url('berita.php')) ?>"><?= ikon('i-kiri') ?> Kembali ke Berita</a></p>
  <h1><?= e($b['judul']) ?></h1>
  <p class="meta" data-tanpa-suara>
    <?= ikon('i-kalender') ?><time datetime="<?= e($b['tanggal']) ?>"><?= e(tgl_id($b['tanggal'])) ?></time>
    <?php if ($b['penulis']): ?> &middot; <?= ikon('i-profil') ?><span>Oleh <?= e($b['penulis']) ?></span><?php endif; ?>
  </p>
  <?= $gambar ?>
  <?php foreach ($paragraf as $p): ?>
    <p><?= nl2br(e(trim($p))) ?></p>
  <?php endforeach; ?>
</article>
<?php require __DIR__ . '/includes/footer.php'; ?>
