<?php
require dirname(__DIR__) . '/includes/config.php';
$admin = wajib_admin();
$pdo   = db();

$daftarStatus = [
    'baru'     => ['i-info',    'Baru dikirim'],
    'diproses' => ['i-saring',  'Diproses'],
    'ditolak'  => ['i-tolak',   'Ditolak'],
    'selesai'  => ['i-centang', 'Selesai'],
];

$tindakan = [
    'diproses' => 'Terima laporan',
    'ditolak'  => 'Tolak laporan',
    'selesai'  => 'Selesai',
];

/* ---------- Ubah status / hapus ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $aksi = $_POST['aksi'] ?? '';
    $lid  = (int) ($_POST['id'] ?? 0);
    if ($aksi === 'status') {
        $st = (string) ($_POST['status'] ?? '');
        $cari = $pdo->prepare('SELECT l.status, t.nama AS tempat, u.nama_lengkap, u.email
                               FROM laporan l JOIN tempat t ON t.id = l.tempat_id JOIN users u ON u.id = l.user_id WHERE l.id = ?');
        $cari->execute([$lid]);
        $lap = $cari->fetch();
        if (!$lap || !isset($tindakan[$st])) {
            pesan('Pilih tindakan untuk laporan ini.', 'error');
        } elseif ($lap['status'] === $st) {
            pesan('Laporan sudah berstatus ' . $daftarStatus[$st][1] . '.');
        } else {
            $pdo->prepare('UPDATE laporan SET status = ? WHERE id = ?')->execute([$st, $lid]);
            // Beri tahu pelapor lewat email (gagal kirim tidak membatalkan perubahan status)
            $terkirim = surat_status_laporan($lap, $lap['tempat'], $st);
            pesan('Laporan diubah menjadi "' . $daftarStatus[$st][1] . '", dan pengguna akan melihatnya di Profil.' . ($terkirim ? ' Email pemberitahuan sudah dikirim ke pelapor.' : ''));
        }
    } elseif ($aksi === 'hapus') {
        $pdo->prepare('DELETE FROM laporan WHERE id = ?')->execute([$lid]);
        pesan('Laporan dihapus.');
    }
    $f = (string) ($_POST['filter'] ?? '');
    arahkan('admin/laporan.php' . (isset($daftarStatus[$f]) ? '?status=' . $f : ''));
}

$saring = (string) ($_GET['status'] ?? 'all');
if ($saring !== 'all' && !isset($daftarStatus[$saring])) {
    $saring = 'all';
}

$sql = 'SELECT l.id, l.yang_lain, l.alasan, l.status, l.created_at, l.tempat_id, t.nama AS tempat, u.nama_lengkap AS pelapor
        FROM laporan l JOIN tempat t ON t.id = l.tempat_id JOIN users u ON u.id = l.user_id'
     . ($saring !== 'all' ? ' WHERE l.status = :s' : '')
     . " ORDER BY (l.status IN ('selesai','ditolak')), l.created_at DESC";
$st = $pdo->prepare($sql);
$st->execute($saring !== 'all' ? [':s' => $saring] : []);
$baris = $st->fetchAll();

/* Jenis disabilitas yang dilaporkan tidak cocok (satu query untuk semua laporan) */
$lapor = [];
if ($baris) {
    $ids = array_map('intval', array_column($baris, 'id'));
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $q   = $pdo->prepare("SELECT ld.laporan_id, j.nama, j.ikon
                          FROM laporan_disabilitas ld JOIN jenis_disabilitas j ON j.id = ld.disabilitas_id
                          WHERE ld.laporan_id IN ($in) ORDER BY j.nama");
    $q->execute($ids);
    foreach ($q->fetchAll() as $r) {
        $lapor[(int) $r['laporan_id']][] = $r;
    }
}

$judul      = 'Kelola laporan';
$areaAdmin  = true;
$aktifAdmin = 'laporan';
require dirname(__DIR__) . '/includes/header.php';
?>
<h1>Kelola laporan</h1>
<p>Laporan dari pengguna tentang informasi tempat yang tidak sesuai. Pilih <strong>Terima laporan</strong>, <strong>Tolak laporan</strong>, atau <strong>Selesai</strong>.</p>

<form class="kartu saring" method="get" action="<?= e(url('admin/laporan.php')) ?>">
  <div class="isian">
    <label for="status" class="suara">Tampilkan status</label>
    <select id="status" name="status">
      <option value="all"<?= $saring === 'all' ? ' selected' : '' ?>>Semua (all)</option>
      <?php foreach ($daftarStatus as $k => [, $lb]): ?>
        <option value="<?= e($k) ?>"<?= $saring === $k ? ' selected' : '' ?>><?= e($lb) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <button type="submit" class="tombol"><?= ikon('i-saring') ?>Tampilkan</button>
</form>

<?php if (!$baris): ?>
  <div class="pesan"><?= ikon('i-info') ?><p>Tidak ada laporan untuk pilihan ini.</p></div>
<?php else: ?>
<div class="tabel-bungkus">
  <table>
    <caption class="sr-only">Daftar laporan pengguna</caption>
    <thead><tr><th scope="col">Tempat</th><th scope="col">Dilaporkan tidak cocok untuk</th><th scope="col">Alasan</th><th scope="col">Pelapor</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($baris as $r): [$ik, $lb] = $daftarStatus[$r['status']]; ?>
      <tr>
        <td><strong><?= e($r['tempat']) ?></strong><br><small><?= e(tgl_id($r['created_at'])) ?></small></td>
        <td>
          <div class="lencana-baris">
            <?php foreach ($lapor[(int) $r['id']] ?? [] as $d) { echo lencana($d); } ?>
            <?php if ($r['yang_lain']): ?><span class="lencana"><?= ikon('i-info') ?><span>Yang lain</span></span><?php endif; ?>
          </div>
        </td>
        <td><?= $r['alasan'] !== '' ? nl2br(e($r['alasan'])) : '-' ?></td>
        <td><?= e($r['pelapor']) ?></td>
        <td><span class="status"><?= ikon($ik) ?><?= e($lb) ?></span></td>
        <td>
          <div class="aksi"><a class="tombol kecil biru" href="<?= e(url('admin/tempat.php?ubah=' . (int) $r['tempat_id'])) ?>"><?= ikon('i-ubah') ?>Ubah tempat</a></div>
          <form method="post" action="<?= e(url('admin/laporan.php')) ?>" class="aksi" style="margin-top:8px">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="status">
            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
            <input type="hidden" name="filter" value="<?= e($saring) ?>">
            <label for="st-<?= (int) $r['id'] ?>" class="sr-only">Pilih tindakan untuk laporan <?= (int) $r['id'] ?></label>
            <select id="st-<?= (int) $r['id'] ?>" name="status" required>
              <option value="" selected disabled>Pilih tindakan</option>
              <?php foreach ($tindakan as $k => $lb2): ?>
                <option value="<?= e($k) ?>"><?= e($lb2) ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="tombol kecil"><?= ikon('i-centang') ?>Simpan</button>
          </form>
          <form method="post" action="<?= e(url('admin/laporan.php')) ?>" data-konfirmasi="Hapus laporan ini?" style="margin-top:8px">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="hapus">
            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
            <input type="hidden" name="filter" value="<?= e($saring) ?>">
            <button type="submit" class="tombol kecil polos"><?= ikon('i-hapus') ?>Hapus</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
