<?php
require __DIR__ . '/includes/config.php';
$judul = 'Beranda';
$aktif = 'beranda';

$gambarHero = 'assets/img/indexamanya.png';

$pdo = db();

/* Kategori disabilitas (urut abjad) beserta jumlah tempat yang cocok. */
$kategori = $pdo->query('SELECT j.kode, j.nama, j.ikon, COUNT(td.tempat_id) AS jml
                         FROM jenis_disabilitas j LEFT JOIN tempat_disabilitas td ON td.disabilitas_id = j.id
                         GROUP BY j.id, j.kode, j.nama, j.ikon ORDER BY j.nama')->fetchAll();

/* Tempat dan berita terbaru. */
$tempatBaru = $pdo->query('SELECT t.id, t.nama, t.alamat, t.gambar, k.nama AS kota
                           FROM tempat t JOIN kota k ON k.id = t.kota_id ORDER BY t.id DESC LIMIT 3')->fetchAll();
$cocok = [];
if ($tempatBaru) {
    $ids = array_map('intval', array_column($tempatBaru, 'id'));
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $q   = $pdo->prepare("SELECT td.tempat_id, j.nama, j.ikon FROM tempat_disabilitas td
                          JOIN jenis_disabilitas j ON j.id = td.disabilitas_id WHERE td.tempat_id IN ($in) ORDER BY j.nama");
    $q->execute($ids);
    foreach ($q->fetchAll() as $r) {
        $cocok[(int) $r['tempat_id']][] = $r;
    }
}
$beritaBaru = $pdo->query('SELECT id, judul, ringkasan, gambar, tanggal FROM berita ORDER BY tanggal DESC, id DESC LIMIT 3')->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<!-- 1. Bagian pembuka -->
<section class="hero" aria-labelledby="judul-hero">
  <div class="hero-teks">
    <p class="kicker" data-tanpa-suara><?= ikon('i-info') ?>Informasi tempat ramah disabilitas</p>
    <h1 id="judul-hero">Tempat ramah untuk semua <span>mulai dari yang teraman</span></h1>
    <p>Cari tempat yang cocok untuk kebutuhan Anda. Setiap tempat dilengkapi alamat dan jenis disabilitas yang didukung.</p>
    <a class="tombol" href="<?= e(url('tempat.php')) ?>"><?= ikon('i-tempat') ?>Cari tempat</a>
  </div>
  <div class="hero-gambar">
    <?= ($gambarHero !== '' && gambar_valid($gambarHero)) ? tag_gambar($gambarHero, 'Ilustrasi AmanYa') : kotak_kosong() ?>
  </div>
</section>

<!-- 2. Pilih berdasarkan kebutuhan (urut abjad) -->
<section class="bagian" aria-labelledby="judul-kategori">
  <div class="bagian-kepala"><h2 id="judul-kategori">Cari berdasarkan kebutuhan</h2></div>
  <ul class="bulatan">
    <?php foreach ($kategori as $k): ?>
      <li>
        <a href="<?= e(url('tempat.php?disabilitas=' . $k['kode'])) ?>">
          <span class="lingkar"><?= ikon($k['ikon']) ?></span>
          <span class="nama"><?= e($k['nama']) ?></span>
          <span class="jumlah"><?= (int) $k['jml'] ?> tempat</span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
</section>

<!-- 3. Tempat terbaru -->
<section class="bagian" aria-labelledby="judul-tempat">
  <div class="bagian-kepala">
    <h2 id="judul-tempat">Tempat terbaru</h2>
    <a href="<?= e(url('tempat.php')) ?>">Lihat semua tempat</a>
  </div>
  <?php if (!$tempatBaru): ?>
    <p>Belum ada tempat.</p>
  <?php else: ?>
  <div class="kisi tiga">
    <?php foreach ($tempatBaru as $t):
        $tautan = url('tempat.php#tempat-' . (int) $t['id']);
        $gb     = daftar_gambar($t['gambar'])[0] ?? '';
    ?>
      <article class="kartu berita-kartu">
        <div class="gambar"><a href="<?= e($tautan) ?>" tabindex="-1" aria-label="Lihat <?= e($t['nama']) ?>"><?= $gb !== '' ? tag_gambar($gb, 'Foto ' . $t['nama']) : kotak_kosong() ?></a></div>
        <div class="isi">
          <h3><a href="<?= e($tautan) ?>"><?= e($t['nama']) ?></a></h3>
          <p class="alamat meta"><?= ikon('i-tempat') ?><span><?= e($t['alamat']) ?>, <?= e($t['kota']) ?></span></p>
          <div class="lencana-baris">
            <?php foreach ($cocok[(int) $t['id']] ?? [] as $d) { echo lencana($d); } ?>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>

<!-- 4. Berita terbaru -->
<section class="bagian" aria-labelledby="judul-berita">
  <div class="bagian-kepala">
    <h2 id="judul-berita">Berita terbaru</h2>
    <a href="<?= e(url('berita.php')) ?>">Lihat semua berita</a>
  </div>
  <?php if (!$beritaBaru): ?>
    <p>Belum ada berita.</p>
  <?php else: ?>
  <div class="kisi tiga">
    <?php foreach ($beritaBaru as $b):
        $tautan = url('berita_detail.php?id=' . (int) $b['id']);
        $path   = (string) ($b['gambar'] ?? '');
    ?>
      <article class="kartu berita-kartu">
        <div class="gambar"><a href="<?= e($tautan) ?>" tabindex="-1" aria-label="Baca berita: <?= e($b['judul']) ?>"><?= ($path !== '' && gambar_valid($path)) ? tag_gambar($path, 'Gambar berita: ' . $b['judul']) : kotak_kosong() ?></a></div>
        <div class="isi">
          <p class="meta" data-tanpa-suara><?= ikon('i-kalender') ?><time datetime="<?= e($b['tanggal']) ?>"><?= e(tgl_id($b['tanggal'])) ?></time></p>
          <h3><a href="<?= e($tautan) ?>"><?= e($b['judul']) ?></a></h3>
          <p><?= e($b['ringkasan']) ?></p>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>

<!-- 5. Tentang dan ajakan melapor -->
<section class="bagian dua-blok" aria-label="Tentang AmanYa">
  <div class="kartu pita-emas">
    <h2>Tentang AmanYa</h2>
    <p>AmanYa membantu menemukan tempat yang ramah disabilitas di Indonesia. Informasi tiap tempat diperiksa dan diperbarui bersama pengguna.</p>
    <div class="aksi"><a class="tombol putih" href="<?= e(url('berita.php')) ?>"><?= ikon('i-berita') ?>Baca berita</a></div>
  </div>
  <div class="kartu pita-biru">
    <h2>Ada yang tidak sesuai?</h2>
    <p>Jika informasi sebuah tempat keliru, kirim laporan lewat simbol bendera pada kartu tempat.</p>
    <div class="aksi"><a class="tombol" href="<?= e(url('profil.php')) ?>"><?= ikon('i-profil') ?>Masuk atau daftar</a></div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
