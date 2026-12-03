<?php
require __DIR__ . '/includes/config.php';
$judul = 'Tempat';
$aktif = 'tempat';

$pdo        = db();
$user       = pengguna();
$daftarKota = $pdo->query('SELECT id, nama FROM kota ORDER BY nama')->fetchAll();
$daftarDis  = $pdo->query('SELECT id, kode, nama, ikon FROM jenis_disabilitas ORDER BY nama')->fetchAll();
$daftarKat  = $pdo->query('SELECT id, kode, nama, ikon FROM kategori_tempat ORDER BY nama')->fetchAll();

/* ---------- Nilai pilihan dari alamat (semua dibersihkan; yang tidak dikenal diabaikan) ---------- */
$kotaPilih = (string) ($_GET['kota'] ?? 'all');
$disPilih  = (string) ($_GET['disabilitas'] ?? 'all');
if ($kotaPilih !== 'all' && !in_array((int) $kotaPilih, array_map('intval', array_column($daftarKota, 'id')), true)) {
    $kotaPilih = 'all';
}
if ($disPilih !== 'all' && !in_array($disPilih, array_column($daftarDis, 'kode'), true)) {
    $disPilih = 'all';
}
// Jenis tempat: boleh lebih dari satu
$katPilih = array_values(array_intersect(array_map('strval', (array) ($_GET['kategori'] ?? [])), array_column($daftarKat, 'kode')));
// Penilaian: boleh lebih dari satu
$nilaiSah  = ['disukai', 'tidak_disukai', 'terfavorit'];
$nilaiPilih = array_values(array_intersect(array_map('strval', (array) ($_GET['penilaian'] ?? [])), $nilaiSah));
$perluMasuk = !$user && array_intersect($nilaiPilih, ['disukai', 'tidak_disukai']);
if (!$user) {
    $nilaiPilih = array_values(array_diff($nilaiPilih, ['disukai', 'tidak_disukai']));
}
// Urutan
$urut = (string) ($_GET['urut'] ?? 'nama');
if (!in_array($urut, ['nama', 'terdekat', 'terjauh'], true)) {
    $urut = 'nama';
}
// Lokasi pengguna (dari GPS di browser). Hanya dipakai untuk menghitung jarak, tidak disimpan.
$lat = $lng = null;
$la = filter_var($_GET['lat'] ?? '', FILTER_VALIDATE_FLOAT);
$lo = filter_var($_GET['lng'] ?? '', FILTER_VALIDATE_FLOAT);
if ($la !== false && $lo !== false && $la >= -90 && $la <= 90 && $lo >= -180 && $lo <= 180) {
    $lat = (float) $la;
    $lng = (float) $lo;
}
$adaLokasi   = $lat !== null;
$butuhLokasi = in_array($urut, ['terdekat', 'terjauh'], true) && !$adaLokasi;

/* ---------- Query ---------- */
$syarat = [];
$param  = [];
if ($kotaPilih !== 'all') {
    $syarat[]    = 't.kota_id = :k';
    $param[':k'] = (int) $kotaPilih;
}
if ($disPilih !== 'all') {
    $syarat[]    = 'EXISTS (SELECT 1 FROM tempat_disabilitas td JOIN jenis_disabilitas j ON j.id = td.disabilitas_id
                            WHERE td.tempat_id = t.id AND j.kode = :d)';
    $param[':d'] = $disPilih;
}
if ($katPilih) {
    $ph = [];
    foreach ($katPilih as $i => $kode) {
        $ph[]              = ':kt' . $i;
        $param[':kt' . $i] = $kode;
    }
    $syarat[] = 'kt.kode IN (' . implode(',', $ph) . ')';
}
$saya = [];
if (in_array('disukai', $nilaiPilih, true)) {
    $saya[] = 'ms.nilai = 1';
}
if (in_array('tidak_disukai', $nilaiPilih, true)) {
    $saya[] = 'ms.nilai = -1';
}
if ($saya) {
    $syarat[] = '(' . implode(' OR ', $saya) . ')';
}
if (in_array('terfavorit', $nilaiPilih, true)) {
    $syarat[] = 'COALESCE(s.suka, 0) >= 1';
}

$jarakSql = 'NULL';
if ($adaLokasi) {
    // Rumus haversine (km). Tempat tanpa koordinat menghasilkan NULL dan ditaruh paling akhir.
    $jarakSql = 'IF(t.lat IS NULL OR t.lng IS NULL, NULL, 6371 * 2 * ASIN(SQRT(
                   POWER(SIN(RADIANS(t.lat - :la1) / 2), 2) +
                   COS(RADIANS(:la2)) * COS(RADIANS(t.lat)) * POWER(SIN(RADIANS(t.lng - :lo1) / 2), 2))))';
    $param[':la1'] = $lat;
    $param[':la2'] = $lat;
    $param[':lo1'] = $lng;
}
$param[':uid'] = $user ? (int) $user['id'] : 0;

if ($adaLokasi && $urut === 'terdekat') {
    $order = '(jarak IS NULL), jarak ASC, suka DESC, t.nama';
} elseif ($adaLokasi && $urut === 'terjauh') {
    $order = '(jarak IS NULL), jarak DESC, suka DESC, t.nama';
} elseif (in_array('terfavorit', $nilaiPilih, true)) {
    $order = 'suka DESC, t.nama';
} else {
    $order = 't.nama';
}

$sql = 'SELECT t.id, t.nama, t.alamat, t.deskripsi, t.gambar, t.terakhir_diverifikasi, t.lat, t.lng,
               k.nama AS kota_nama, kt.nama AS kategori_nama, kt.ikon AS kategori_ikon,
               COALESCE(s.suka, 0) AS suka, COALESCE(s.tidak, 0) AS tidak_suka, ms.nilai AS nilai_saya,
               ' . $jarakSql . ' AS jarak
        FROM tempat t
        JOIN kota k ON k.id = t.kota_id
        LEFT JOIN kategori_tempat kt ON kt.id = t.kategori_id
        LEFT JOIN (SELECT tempat_id, SUM(nilai = 1) AS suka, SUM(nilai = -1) AS tidak FROM tempat_suka GROUP BY tempat_id) s ON s.tempat_id = t.id
        LEFT JOIN tempat_suka ms ON ms.tempat_id = t.id AND ms.user_id = :uid'
     . ($syarat ? ' WHERE ' . implode(' AND ', $syarat) : '') . ' ORDER BY ' . $order;
$st = $pdo->prepare($sql);
$st->execute($param);
$tempat = $st->fetchAll();

/* Jenis disabilitas tiap tempat (satu query untuk semua tempat). */
$cocok = [];
if ($tempat) {
    $ids = array_map('intval', array_column($tempat, 'id'));
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $q   = $pdo->prepare("SELECT td.tempat_id, j.id, j.kode, j.nama, j.ikon
                          FROM tempat_disabilitas td JOIN jenis_disabilitas j ON j.id = td.disabilitas_id
                          WHERE td.tempat_id IN ($in) ORDER BY j.nama");
    $q->execute($ids);
    foreach ($q->fetchAll() as $r) {
        $cocok[(int) $r['tempat_id']][] = $r;
    }
}

$kembaliUrl = alamat_sekarang();   // dipakai tombol suka untuk kembali ke daftar yang sama
$adaFilter  = $kotaPilih !== 'all' || $disPilih !== 'all' || $katPilih || $nilaiPilih || $urut !== 'nama';

require __DIR__ . '/includes/header.php';
?>
<h1>Tempat</h1>
<p>Pilih lokasi, jenis disabilitas, jenis tempat, urutan, dan penilaian, lalu tekan tombol Tampilkan. Pilihan bertanda kotak boleh dipilih lebih dari satu.</p>

<form class="kartu saring lengkap" method="get" action="<?= e(url('tempat.php')) ?>" data-form-saring>
  <div class="saring-baris">
    <div class="isian">
      <label for="kota" class="suara">Lokasi</label>
      <select id="kota" name="kota">
        <option value="all"<?= $kotaPilih === 'all' ? ' selected' : '' ?>>Semua (all)</option>
        <?php foreach ($daftarKota as $k): ?>
          <option value="<?= (int) $k['id'] ?>"<?= $kotaPilih === (string) $k['id'] ? ' selected' : '' ?>><?= e($k['nama']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="isian">
      <label for="disabilitas" class="suara">Jenis disabilitas</label>
      <select id="disabilitas" name="disabilitas">
        <option value="all"<?= $disPilih === 'all' ? ' selected' : '' ?>>Semua (all)</option>
        <?php foreach ($daftarDis as $d): ?>
          <option value="<?= e($d['kode']) ?>"<?= $disPilih === $d['kode'] ? ' selected' : '' ?>><?= e($d['nama']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="isian">
      <label for="urut" class="suara">Urutkan</label>
      <select id="urut" name="urut" data-urut>
        <option value="nama"<?= $urut === 'nama' ? ' selected' : '' ?>>Nama (A sampai Z)</option>
        <option value="terdekat"<?= $urut === 'terdekat' ? ' selected' : '' ?>>Terdekat dari lokasi saya</option>
        <option value="terjauh"<?= $urut === 'terjauh' ? ' selected' : '' ?>>Terjauh dari lokasi saya</option>
      </select>
    </div>
  </div>

  <fieldset>
    <legend>Jenis tempat (tanpa centang = Semua)</legend>
    <div class="grup-pilih">
      <?php foreach ($daftarKat as $kt): ?>
        <label class="pilih"><input type="checkbox" name="kategori[]" value="<?= e($kt['kode']) ?>"<?= in_array($kt['kode'], $katPilih, true) ? ' checked' : '' ?>>
          <?= ikon($kt['ikon']) ?><span><?= e($kt['nama']) ?></span></label>
      <?php endforeach; ?>
    </div>
  </fieldset>

  <fieldset>
    <legend>Penilaian (boleh dipilih lebih dari satu)</legend>
    <div class="grup-pilih">
      <label class="pilih"><input type="checkbox" name="penilaian[]" value="terfavorit"<?= in_array('terfavorit', $nilaiPilih, true) ? ' checked' : '' ?>>
        <?= ikon('i-bintang') ?><span>Terfavorit (paling banyak disukai)</span></label>
      <label class="pilih"><input type="checkbox" name="penilaian[]" value="disukai"<?= in_array('disukai', $nilaiPilih, true) ? ' checked' : '' ?><?= $user ? '' : ' disabled' ?>>
        <?= ikon('i-suka') ?><span>Yang saya sukai</span></label>
      <label class="pilih"><input type="checkbox" name="penilaian[]" value="tidak_disukai"<?= in_array('tidak_disukai', $nilaiPilih, true) ? ' checked' : '' ?><?= $user ? '' : ' disabled' ?>>
        <?= ikon('i-takasuka') ?><span>Yang saya tidak sukai</span></label>
    </div>
    <?php if (!$user): ?>
      <p class="petunjuk" data-tanpa-suara><a href="<?= e(url('login.php?next=' . rawurlencode($kembaliUrl))) ?>">Masuk</a> untuk memakai pilihan &quot;Yang saya sukai&quot; dan &quot;Yang saya tidak sukai&quot;.</p>
    <?php endif; ?>
  </fieldset>

  <input type="hidden" name="lat" value="<?= $adaLokasi ? e((string) $lat) : '' ?>" data-lat>
  <input type="hidden" name="lng" value="<?= $adaLokasi ? e((string) $lng) : '' ?>" data-lng>
  <div class="gps-baris">
    <button type="button" class="tombol putih kecil" data-gps><?= ikon('i-gps') ?>Gunakan lokasi saya</button>
    <?php if ($adaLokasi): ?><button type="button" class="tombol polos kecil" data-hapus-lokasi>Hapus lokasi</button><?php endif; ?>
    <p class="petunjuk" role="status" data-gps-info>
      <?= $adaLokasi ? 'Lokasi Anda dipakai untuk menghitung jarak. Lokasi tidak disimpan di server.' : 'Lokasi dibutuhkan untuk urutan terdekat atau terjauh. Browser akan meminta izin Anda.' ?>
    </p>
  </div>
  <div class="saring-aksi">
    <button type="submit" class="tombol"><?= ikon('i-saring') ?>Tampilkan</button>
    <?php if ($adaFilter || $adaLokasi): ?><a href="<?= e(url('tempat.php')) ?>">Atur ulang pilihan</a><?php endif; ?>
  </div>
</form>

<?php if ($perluMasuk): ?>
  <div class="pesan" role="alert"><?= ikon('i-info') ?><p>Untuk memakai pilihan &quot;Yang saya sukai&quot; atau &quot;Yang saya tidak sukai&quot;, silakan <a href="<?= e(url('login.php?next=' . rawurlencode($kembaliUrl))) ?>">masuk</a> dulu.</p></div>
<?php endif; ?>
<?php if ($butuhLokasi): ?>
  <div class="pesan" role="alert"><?= ikon('i-info') ?><p>Urutan terdekat atau terjauh butuh lokasi Anda. Tekan tombol &quot;Gunakan lokasi saya&quot;. Sementara itu daftar diurutkan menurut nama.</p></div>
<?php endif; ?>

<p role="status" data-tanpa-suara>Menampilkan <?= count($tempat) ?> tempat.</p>

<?php if (!$tempat): ?>
  <div class="pesan"><?= ikon('i-info') ?><p>Belum ada tempat yang cocok dengan pilihan ini. Coba kurangi pilihan atau tekan &quot;Atur ulang pilihan&quot;.</p></div>
<?php else: ?>
  <div class="kisi dua">
    <?php foreach ($tempat as $t):
        $tid   = (int) $t['id'];
        $milik = $cocok[$tid] ?? [];
        $slide = [];
        foreach (daftar_gambar($t['gambar']) as $i => $p) {
            $slide[] = tag_gambar($p, 'Foto ' . ($i + 1) . ' ' . $t['nama']);
        }
        if (!$slide) {
            $slide[] = kotak_kosong();   // belum ada gambar: tampil kotak penanda
        }
        $opsi  = array_map(fn($d) => ['id' => (int) $d['id'], 'nama' => $d['nama'], 'ikon' => $d['ikon']], $milik);
        $saya  = $t['nilai_saya'] === null ? 0 : (int) $t['nilai_saya'];
        $masukKe = url('login.php?next=' . rawurlencode($kembaliUrl));
    ?>
      <article class="kartu tempat-kartu" id="tempat-<?= $tid ?>">
        <?= geser($slide, 'Foto ' . $t['nama']) ?>
        <h2 class="h3"><?= e($t['nama']) ?></h2>
        <?php if (!empty($t['kategori_nama'])): ?><div class="lencana-baris"><?= lencana_kategori($t) ?></div><?php endif; ?>

        <!-- Jalan: tautan ke Google Maps (tab baru) -->
        <p class="alamat">
          <?= ikon('i-tempat') ?>
          <span><a href="<?= e(gmaps_cari($t)) ?>" target="_blank" rel="noopener noreferrer"><?= e($t['alamat']) ?>, <?= e($t['kota_nama']) ?><span class="sr-only"> (buka di Google Maps, tab baru)</span></a></span>
        </p>
        <p class="rute-baris" data-tanpa-suara>
          <a href="<?= e(gmaps_cari($t)) ?>" target="_blank" rel="noopener noreferrer"><?= ikon('i-peta') ?>Lihat di Google Maps<span class="sr-only"> (tab baru)</span></a>
          <a href="<?= e(gmaps_rute($t)) ?>" target="_blank" rel="noopener noreferrer"><?= ikon('i-rute') ?>Rute ke sini<span class="sr-only"> (tab baru)</span></a>
        </p>
        <?php if ($t['jarak'] !== null): ?>
          <p class="jarak" data-tanpa-suara><?= ikon('i-gps') ?> Sekitar <?= e(format_jarak((float) $t['jarak'])) ?> dari lokasi Anda</p>
        <?php endif; ?>

        <?php if (!empty($t['deskripsi'])): ?><p><?= e($t['deskripsi']) ?></p><?php endif; ?>
        <p data-tanpa-suara><strong>Cocok untuk:</strong></p>
        <div class="lencana-baris">
          <?php foreach ($milik as $d) { echo lencana($d); } ?>
          <?php if (!$milik): ?><span>Belum ada data kecocokan.</span><?php endif; ?>
        </div>

        <!-- Suka / tidak suka. Belum masuk: tombol membawa ke halaman masuk. -->
        <div class="suka-baris" role="group" aria-label="Penilaian untuk <?= e($t['nama']) ?>" data-tanpa-suara>
          <?php foreach ([[1, 'i-suka', 'Suka', (int) $t['suka']], [-1, 'i-takasuka', 'Tidak suka', (int) $t['tidak_suka']]] as [$nilai, $ik, $lb, $jml]):
              $aktifIni = $saya === $nilai; ?>
            <?php if ($user): ?>
              <form method="post" action="<?= e(url('suka.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="tempat_id" value="<?= $tid ?>">
                <input type="hidden" name="nilai" value="<?= $aktifIni ? 0 : $nilai ?>">
                <input type="hidden" name="kembali" value="<?= e($kembaliUrl) ?>">
                <button type="submit" class="tombol kecil putih suka-btn" aria-pressed="<?= $aktifIni ? 'true' : 'false' ?>">
                  <?= ikon($ik) ?><span><?= $lb ?></span><span class="hitung"><?= $jml ?></span>
                  <?php if ($aktifIni): ?><span class="sr-only">(pilihan Anda, tekan untuk membatalkan)</span><?php endif; ?>
                </button>
              </form>
            <?php else: ?>
              <a class="tombol kecil putih suka-btn" href="<?= e($masukKe) ?>" aria-pressed="false" role="button" aria-label="<?= e($lb) ?>: <?= $jml ?> orang. Masuk dulu untuk menilai">
                <?= ikon($ik) ?><span><?= $lb ?></span><span class="hitung"><?= $jml ?></span>
              </a>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>

        <p class="meta" data-tanpa-suara>
          <?= ikon('i-kalender') ?>
          <span><?= $t['terakhir_diverifikasi'] ? 'Terakhir diverifikasi: ' . e(tgl_id($t['terakhir_diverifikasi'])) : 'Belum diverifikasi' ?></span>
        </p>
        <!-- Simbol laporan. Belum login: tautan ini membawa ke halaman masuk. Sudah login: membuka popup. -->
        <a class="tombol-lapor" href="<?= e(url('lapor.php?tempat=' . $tid)) ?>" <?= $user ? 'data-lapor' : '' ?>
           data-id="<?= $tid ?>" data-nama="<?= e($t['nama']) ?>" data-opsi="<?= e(json_encode($opsi, JSON_UNESCAPED_UNICODE)) ?>"
           aria-label="Laporkan ketidaksesuaian untuk <?= e($t['nama']) ?>" title="Laporkan ketidaksesuaian">
          <?= ikon('i-bendera') ?>
        </a>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($user): ?>
<!-- Popup laporan (diisi oleh app.js) -->
<dialog id="dlg-lapor" aria-labelledby="dlg-judul">
  <div class="dialog-kepala">
    <h2 id="dlg-judul">Laporkan ketidaksesuaian</h2>
    <button type="button" class="tombol kecil polos" data-tutup aria-label="Tutup"><?= ikon('i-tutup') ?>Tutup</button>
  </div>
  <?= form_lapor(null, []) ?>
</dialog>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
