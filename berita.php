<?php
require __DIR__ . '/includes/config.php';
$judul = 'Berita';
$aktif = 'berita';

$perHalaman = 9;
$pdo   = db();
$total = (int) $pdo->query('SELECT COUNT(*) FROM berita')->fetchColumn();
$jumlahHalaman = max(1, (int) ceil($total / $perHalaman));
$hal   = min($jumlahHalaman, max(1, (int) ($_GET['hal'] ?? 1)));

$st = $pdo->prepare('SELECT id, judul, ringkasan, gambar, tanggal FROM berita ORDER BY tanggal DESC, id DESC LIMIT :lim OFFSET :off');
$st->bindValue(':lim', $perHalaman, PDO::PARAM_INT);
$st->bindValue(':off', ($hal - 1) * $perHalaman, PDO::PARAM_INT);
$st->execute();
$baris = $st->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<h1>Berita</h1>
<p>Kabar terbaru seputar tempat dan kegiatan yang ramah disabilitas. Pilih gambar atau judul untuk membaca isi berita.</p>

<?php if (!$baris): ?>
  <div class="pesan" role="status"><?= ikon('i-info') ?><p>Belum ada berita.</p></div>
<?php else: ?>
  <div class="kisi tiga">
    <?php foreach ($baris as $b):
        $tautan = url('berita_detail.php?id=' . (int) $b['id']);
        $path   = (string) ($b['gambar'] ?? '');
        $gambar = ($path !== '' && gambar_valid($path)) ? tag_gambar($path, 'Gambar berita: ' . $b['judul']) : kotak_kosong();
    ?>
      <article class="kartu berita-kartu">
        <div class="gambar"><a href="<?= e($tautan) ?>" aria-label="Baca berita: <?= e($b['judul']) ?>" tabindex="-1"><?= $gambar ?></a></div>
        <div class="isi">
          <p class="meta" data-tanpa-suara><?= ikon('i-kalender') ?><time datetime="<?= e($b['tanggal']) ?>"><?= e(tgl_id($b['tanggal'])) ?></time></p>
          <h2><a href="<?= e($tautan) ?>"><?= e($b['judul']) ?></a></h2>
          <p><?= e($b['ringkasan']) ?></p>
          <a class="tombol kecil" href="<?= e($tautan) ?>">Baca selengkapnya<?= ikon('i-kanan') ?></a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>

  <?php if ($jumlahHalaman > 1): ?>
    <nav class="halaman-nomor" aria-label="Halaman berita">
      <?php if ($hal > 1): ?><a class="tombol" href="<?= e(url('berita.php?hal=' . ($hal - 1))) ?>"><?= ikon('i-kiri') ?>Sebelumnya</a><?php endif; ?>
      <span>Halaman <?= $hal ?> dari <?= $jumlahHalaman ?></span>
      <?php if ($hal < $jumlahHalaman): ?><a class="tombol" href="<?= e(url('berita.php?hal=' . ($hal + 1))) ?>">Berikutnya<?= ikon('i-kanan') ?></a><?php endif; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
