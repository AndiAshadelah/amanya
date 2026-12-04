<?php
$user       = pengguna();
$aktif      = $aktif ?? '';
$areaAdmin  = $areaAdmin ?? false;
$aktifAdmin = $aktifAdmin ?? '';

// "Profil" tanpa login otomatis dialihkan ke halaman masuk oleh profil.php
$menu = [
    'beranda' => ['index.php',  'Beranda', 'i-beranda'],
    'berita'  => ['berita.php', 'Berita',  'i-berita'],
    'tempat'  => ['tempat.php', 'Tempat',  'i-tempat'],
    'profil'  => ['profil.php', 'Profil',  'i-profil'],
];
$menuAdmin = [
    'dasbor'  => ['admin/index.php',   'Dasbor',  'i-dasbor'],
    'berita'  => ['admin/berita.php',  'Berita',  'i-berita'],
    'tempat'  => ['admin/tempat.php',  'Tempat',  'i-tempat'],
    'laporan' => ['admin/laporan.php', 'Laporan', 'i-bendera'],
    'sandi'   => ['admin/sandi.php',   'Kata sandi', 'i-kunci'],
    'situs'   => ['index.php',         'Lihat situs', 'i-beranda'],
];
$daftarMenu = $areaAdmin ? $menuAdmin : $menu;
$penanda    = $areaAdmin ? $aktifAdmin : $aktif;

// Tema tampilan: 'aksesibel' (4 warna palet, ramah buta warna) atau 'warna' (lebih berwarna)
$tema     = tema_sekarang();
$temaLain = $tema === 'warna' ? 'aksesibel' : 'warna';
$cssVer   = fn(string $f): int => (int) @filemtime(dirname(__DIR__) . '/assets/css/' . $f);
?>
<!DOCTYPE html>
<html lang="id" data-tema="<?= e($tema) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(($judul ?? 'Beranda') . ' | ' . NAMA_SITUS) ?></title>
  <meta name="description" content="AmanYa: informasi tempat ramah disabilitas di Indonesia.">
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=<?= $cssVer('style.css') ?>">
  <?php if ($tema === 'warna'): ?>
  <link rel="stylesheet" href="<?= e(url('assets/css/tema-warna.css')) ?>?v=<?= $cssVer('tema-warna.css') ?>">
  <?php endif; ?>
  <?php if (LOGO_SITUS !== '' && gambar_valid(LOGO_SITUS)): ?>
  <link rel="icon" href="<?= e(url(LOGO_SITUS)) ?>">
  <?php endif; ?>
  <script src="<?= e(url('assets/js/app.js')) ?>?v=<?= (int) @filemtime(dirname(__DIR__) . '/assets/js/app.js') ?>" defer></script>
</head>
<body>
<?php require __DIR__ . '/ikon.php'; ?>
<a class="lewati" href="#isi">Lewati ke isi utama</a>

<header class="kepala">
  <div class="bungkus bar">
    <a class="logo" href="<?= e(url($areaAdmin ? 'admin/index.php' : 'index.php')) ?>" aria-label="<?= e(NAMA_SITUS) ?><?= $areaAdmin ? ', dasbor admin' : ', ke Beranda' ?>">
      <?= logo_situs() ?><span>Aman<b>Ya</b></span><?= $areaAdmin ? '<small>Admin</small>' : '' ?>
    </a>
    <button type="button" class="tombol kecil tombol-menu" aria-expanded="false" aria-controls="menu-utama">
      <?= ikon('i-menu') ?><span>Menu</span>
    </button>
    <nav id="menu-utama" class="menu" aria-label="<?= $areaAdmin ? 'Menu admin' : 'Menu utama' ?>">
      <ul>
        <?php foreach ($daftarMenu as $kunci => [$href, $label, $ik]): ?>
          <li>
            <a class="menu-tautan" href="<?= e(url($href)) ?>"<?= $penanda === $kunci ? ' aria-current="page"' : '' ?>>
              <?= ikon($ik) ?><span><?= e($label) ?></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <a class="tombol kecil putih tombol-tema" rel="nofollow"
       href="<?= e(url('tema.php?pakai=' . $temaLain . '&kembali=' . rawurlencode(alamat_sekarang()))) ?>"
       aria-label="Ganti tampilan menjadi <?= e(TEMA_DAFTAR[$temaLain]) ?>. Tampilan sekarang: <?= e(TEMA_DAFTAR[$tema]) ?>">
      <?= ikon('i-tema') ?><span>Tampilan <?= e(TEMA_DAFTAR[$temaLain]) ?></span>
    </a>
  </div>
</header>

<main id="isi" tabindex="-1">
<div class="bungkus halaman">
<?= tampil_pesan() ?>
