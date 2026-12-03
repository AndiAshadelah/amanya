<?php
require __DIR__ . '/includes/config.php';
$user  = wajib_login();   // belum login -> otomatis ke halaman masuk
$judul = 'Profil';
$aktif = 'profil';

$st = db()->prepare('SELECT l.alasan, l.status, l.created_at, t.nama AS tempat
                     FROM laporan l JOIN tempat t ON t.id = l.tempat_id
                     WHERE l.user_id = ? ORDER BY l.created_at DESC LIMIT 20');
$st->execute([$user['id']]);
$laporan = $st->fetchAll();

// Yang dilihat pengguna: laporan yang diterima admin tampil sebagai "Diproses".
$labelStatus = ['baru' => ['i-info', 'Baru dikirim'], 'diproses' => ['i-saring', 'Diproses'], 'ditolak' => ['i-tolak', 'Ditolak'], 'selesai' => ['i-centang', 'Selesai']];

require __DIR__ . '/includes/header.php';
?>
<h1>Profil</h1>

<div class="kartu" style="margin-bottom:28px">
  <h2 class="h3">Data akun</h2>
  <dl class="daftar-data">
    <dt><?= ikon('i-profil') ?>Nama</dt><dd><?= e($user['nama_lengkap']) ?></dd>
    <dt><?= ikon('i-info') ?>Email</dt><dd><?= e($user['email']) ?></dd>
    <dt><?= ikon('i-dasbor') ?>Peran</dt><dd><?= $user['role'] === 'admin' ? 'Admin' : 'Pengguna' ?></dd>
    <dt><?= ikon('i-kalender') ?>Bergabung</dt><dd><?= e(tgl_id($user['created_at'])) ?></dd>
  </dl>
  <div class="aksi-form">
    <?php if ($user['role'] === 'admin'): ?>
      <a class="tombol biru" href="<?= e(url('admin/index.php')) ?>"><?= ikon('i-dasbor') ?>Buka dasbor admin</a>
    <?php endif; ?>
    <form method="post" action="<?= e(url('logout.php')) ?>">
      <?= csrf_field() ?>
      <button type="submit" class="tombol putih"><?= ikon('i-keluar') ?>Keluar</button>
    </form>
  </div>
</div>

<h2>Laporan saya</h2>
<p data-tanpa-suara>Status laporan: <strong>Baru dikirim</strong> (menunggu admin), <strong>Diproses</strong> (diterima admin dan sedang diperiksa), <strong>Ditolak</strong>, atau <strong>Selesai</strong>.</p>
<?php if (!$laporan): ?>
  <p>Anda belum pernah mengirim laporan. Untuk melapor, buka menu Tempat lalu tekan simbol bendera pada tempat yang informasinya tidak sesuai.</p>
<?php else: ?>
  <div class="tabel-bungkus">
    <table>
      <caption class="sr-only">Daftar laporan yang pernah Anda kirim</caption>
      <thead><tr><th scope="col">Tempat</th><th scope="col">Alasan</th><th scope="col">Tanggal</th><th scope="col">Status</th></tr></thead>
      <tbody>
        <?php foreach ($laporan as $l): [$ik, $lb] = $labelStatus[$l['status']]; ?>
          <tr>
            <td><?= e($l['tempat']) ?></td>
            <td><?= $l['alasan'] !== '' ? e($l['alasan']) : '-' ?></td>
            <td><?= e(tgl_id($l['created_at'])) ?></td>
            <td><span class="status"><?= ikon($ik) ?><?= e($lb) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
