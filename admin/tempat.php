<?php
require dirname(__DIR__) . '/includes/config.php';
$admin = wajib_admin();
$pdo   = db();

$daftarKota = $pdo->query('SELECT id, nama FROM kota ORDER BY nama')->fetchAll();
$daftarDis  = $pdo->query('SELECT id, nama, ikon FROM jenis_disabilitas ORDER BY nama')->fetchAll();
$daftarKat  = $pdo->query('SELECT id, nama FROM kategori_tempat ORDER BY nama')->fetchAll();

/* ---------- Pengaturan unggah foto ---------- */
const FOTO_MAKS_BYTE   = 2 * 1024 * 1024;   // maksimal 2 MB per foto
const FOTO_MAKS_JUMLAH = 8;                 // maksimal foto per tempat
const FOTO_JENIS       = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

/** Hapus file foto dari assets/img/. Hanya file hasil unggahan formulir ini (nama tYYMMDD-xxxxxxxxxxxx.ext)
 *  yang ikut dihapus dari server; file yang Anda taruh sendiri di folder itu tidak disentuh. */
function hapus_berkas_foto(string $path): void
{
    if (!gambar_valid($path) || !preg_match('~^assets/img/t\d{6}-[0-9a-f]{12}\.(jpg|png|webp)$~', $path)) { return; }
    $lengkap = dirname(__DIR__) . '/' . $path;
    if (is_file($lengkap)) { @unlink($lengkap); }
}

/** Rapikan $_FILES['foto'] menjadi daftar file yang benar-benar dipilih. */
function berkas_terunggah(): array
{
    $hasil = [];
    $f = $_FILES['foto'] ?? null;
    if (!$f || !is_array($f['name'] ?? null)) { return $hasil; }
    foreach ($f['name'] as $i => $nama) {
        if (($f['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { continue; }
        $hasil[] = ['nama' => (string) $nama, 'tmp' => (string) $f['tmp_name'][$i], 'error' => (int) $f['error'][$i], 'ukuran' => (int) $f['size'][$i]];
    }
    return $hasil;
}

/* ---------- Hapus ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    csrf_cek();
    $hid = (int) ($_POST['id'] ?? 0);
    $g   = $pdo->prepare('SELECT gambar FROM tempat WHERE id = ?');
    $g->execute([$hid]);
    $fotoLama = daftar_gambar((string) $g->fetchColumn());
    $pdo->prepare('DELETE FROM tempat WHERE id = ?')->execute([$hid]);
    foreach ($fotoLama as $f) { hapus_berkas_foto($f); }
    pesan('Tempat dihapus.');
    arahkan('admin/tempat.php');
}

/* ---------- Simpan (tambah / ubah) ---------- */
$galat   = [];
$ubah    = null;
$id      = (int) ($_GET['ubah'] ?? $_POST['id'] ?? 0);
$isi     = ['nama' => '', 'kota_id' => (string) ($daftarKota[0]['id'] ?? ''), 'alamat' => '', 'deskripsi' => '',
            'gambar' => '', 'kategori_id' => '', 'koordinat' => '', 'terakhir_diverifikasi' => ''];
$dipilih = [];

if ($id) {
    $s = $pdo->prepare('SELECT * FROM tempat WHERE id = ?');
    $s->execute([$id]);
    $ubah = $s->fetch() ?: null;
    if ($ubah) {
        foreach ($isi as $k => $_) {
            $isi[$k] = (string) ($ubah[$k] ?? '');
        }
        $isi['koordinat'] = ($ubah['lat'] !== null && $ubah['lng'] !== null) ? (float) $ubah['lat'] . ', ' . (float) $ubah['lng'] : '';
        $q = $pdo->prepare('SELECT disabilitas_id FROM tempat_disabilitas WHERE tempat_id = ?');
        $q->execute([$ubah['id']]);
        $dipilih = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'simpan') {
    csrf_cek();
    foreach (array_keys($isi) as $k) {
        if ($k === 'gambar') { continue; }   // foto diatur lewat unggah, bukan lewat teks
        $isi[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    $sah     = array_map('intval', array_column($daftarDis, 'id'));
    $dipilih = array_values(array_unique(array_intersect(array_map('intval', (array) ($_POST['disabilitas'] ?? [])), $sah)));

    if ($isi['nama'] === '' || mb_strlen($isi['nama']) > 150) { $galat[] = 'Nama tempat wajib diisi (maksimal 150 karakter).'; }
    if ($isi['alamat'] === '' || mb_strlen($isi['alamat']) > 255) { $galat[] = 'Alamat (nama jalan) wajib diisi (maksimal 255 karakter).'; }
    if (!in_array((int) $isi['kota_id'], array_map('intval', array_column($daftarKota, 'id')), true)) { $galat[] = 'Kota tidak valid.'; }
    if ($isi['terakhir_diverifikasi'] !== '' && !tanggal_valid($isi['terakhir_diverifikasi'])) { $galat[] = 'Tanggal verifikasi tidak valid.'; }
    if (!$dipilih) { $galat[] = 'Pilih minimal satu jenis disabilitas yang cocok.'; }
    if ($isi['kategori_id'] !== '' && !in_array((int) $isi['kategori_id'], array_map('intval', array_column($daftarKat, 'id')), true)) { $galat[] = 'Jenis tempat tidak valid.'; }

    // Koordinat dari Google Maps, format: -5.147700, 119.432700 (lintang, bujur). Boleh dikosongkan.
    $lat = $lng = null;
    if ($isi['koordinat'] !== '') {
        if (preg_match('/^(-?\d{1,2}(?:\.\d+)?)\s*[,;\s]\s*(-?\d{1,3}(?:\.\d+)?)$/', $isi['koordinat'], $mk)
            && abs((float) $mk[1]) <= 90 && abs((float) $mk[2]) <= 180) {
            $lat = round((float) $mk[1], 6);
            $lng = round((float) $mk[2], 6);
        } else {
            $galat[] = 'Koordinat tidak valid. Tempel dari Google Maps, contoh: -5.147700, 119.432700 (pakai titik untuk desimal).';
        }
    }

    /* ----- Foto: yang dipertahankan + yang baru diunggah ----- */
    $fotoAda    = $ubah ? daftar_gambar((string) $ubah['gambar']) : [];
    $minta      = array_map('strval', (array) ($_POST['hapus_gambar'] ?? []));
    $fotoBuang  = array_values(array_intersect($fotoAda, $minta));
    $fotoSisa   = array_values(array_diff($fotoAda, $fotoBuang));
    $unggahan   = berkas_terunggah();
    $siapSimpan = [];   // [tmp, nama tujuan]

    if (count($fotoSisa) + count($unggahan) > FOTO_MAKS_JUMLAH) {
        $galat[] = 'Satu tempat maksimal ' . FOTO_MAKS_JUMLAH . ' foto.';
    } else {
        foreach ($unggahan as $u) {
            $nm = $u['nama'];
            if ($u['error'] === UPLOAD_ERR_INI_SIZE || $u['error'] === UPLOAD_ERR_FORM_SIZE || $u['ukuran'] > FOTO_MAKS_BYTE) {
                $galat[] = 'Foto "' . $nm . '" terlalu besar (maksimal ' . (FOTO_MAKS_BYTE / 1048576) . ' MB).'; continue;
            }
            if ($u['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($u['tmp'])) {
                $galat[] = 'Foto "' . $nm . '" gagal diunggah. Coba lagi.'; continue;
            }
            $info = @getimagesize($u['tmp']);
            $mime = $info['mime'] ?? '';
            if (!$info || !isset(FOTO_JENIS[$mime])) {
                $galat[] = 'File "' . $nm . '" bukan foto yang didukung (hanya JPG, PNG, atau WebP).'; continue;
            }
            $siapSimpan[] = [$u['tmp'], 't' . date('ymd') . '-' . bin2hex(random_bytes(6)) . '.' . FOTO_JENIS[$mime]];
        }
        if ($siapSimpan && !is_writable(dirname(__DIR__) . '/assets/img')) {
            $galat[] = 'Folder assets/img tidak bisa ditulisi oleh server. Periksa izin folder di hosting.';
        }
    }

    if (!$galat) {
        $ver = $isi['terakhir_diverifikasi'] === '' ? null : $isi['terakhir_diverifikasi'];

        // Pindahkan foto baru ke assets/img/ lebih dulu
        $fotoBaru = [];
        foreach ($siapSimpan as [$tmp, $tujuan]) {
            if (move_uploaded_file($tmp, dirname(__DIR__) . '/assets/img/' . $tujuan)) {
                $fotoBaru[] = 'assets/img/' . $tujuan;
            } else {
                $galat[] = 'Foto gagal disimpan di server.';
            }
        }
        if ($galat) {
            foreach ($fotoBaru as $f) { hapus_berkas_foto($f); }
        }
    }

    if (!$galat) {
        $isi['gambar'] = implode("\n", array_merge($fotoSisa, $fotoBaru));
        $pdo->beginTransaction();
        if ($ubah) {
            $pdo->prepare('UPDATE tempat SET nama=?, kota_id=?, alamat=?, deskripsi=?, gambar=?, kategori_id=?, lat=?, lng=?, terakhir_diverifikasi=? WHERE id=?')
                ->execute([$isi['nama'], (int) $isi['kota_id'], $isi['alamat'], $isi['deskripsi'], $isi['gambar'], $isi['kategori_id'] === '' ? null : (int) $isi['kategori_id'], $lat, $lng, $ver, $ubah['id']]);
            $tid = (int) $ubah['id'];
            $pdo->prepare('DELETE FROM tempat_disabilitas WHERE tempat_id = ?')->execute([$tid]);
            $psn = 'Tempat diperbarui.';
        } else {
            $pdo->prepare('INSERT INTO tempat (nama, kota_id, alamat, deskripsi, gambar, kategori_id, lat, lng, terakhir_diverifikasi) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$isi['nama'], (int) $isi['kota_id'], $isi['alamat'], $isi['deskripsi'], $isi['gambar'], $isi['kategori_id'] === '' ? null : (int) $isi['kategori_id'], $lat, $lng, $ver]);
            $tid = (int) $pdo->lastInsertId();
            $psn = 'Tempat ditambahkan.';
        }
        $ins = $pdo->prepare('INSERT INTO tempat_disabilitas (tempat_id, disabilitas_id) VALUES (?, ?)');
        foreach ($dipilih as $did) {
            $ins->execute([$tid, $did]);
        }
        $pdo->commit();
        foreach ($fotoBuang as $f) { hapus_berkas_foto($f); }   // file hasil unggahan dihapus setelah data tersimpan
        pesan($psn);
        arahkan('admin/tempat.php');
    }
}

$baris = $pdo->query("SELECT t.id, t.nama, t.alamat, t.terakhir_diverifikasi, t.lat, kt.nama AS kategori, k.nama AS kota,
                             (SELECT COUNT(*) FROM laporan l WHERE l.tempat_id = t.id AND l.status NOT IN ('selesai','ditolak')) AS laporan_terbuka
                      FROM tempat t JOIN kota k ON k.id = t.kota_id LEFT JOIN kategori_tempat kt ON kt.id = t.kategori_id ORDER BY t.nama")->fetchAll();

$judul      = 'Kelola tempat';
$areaAdmin  = true;
$aktifAdmin = 'tempat';
require dirname(__DIR__) . '/includes/header.php';
?>
<h1>Kelola tempat</h1>
<p>Tambah, ubah, atau hapus tempat. Kecocokan yang Anda centang dipakai untuk filter di halaman Tempat.</p>

<div class="kartu form-kartu lebar" style="margin-bottom:32px">
  <h2 class="h3"><?= $ubah ? 'Ubah tempat' : 'Tambah tempat' ?></h2>
  <?php if ($galat): ?>
    <div class="pesan" role="alert"><?= ikon('i-info') ?><div><p>Perhatian, mohon periksa isian berikut:</p><ul>
      <?php foreach ($galat as $g): ?><li><?= e($g) ?></li><?php endforeach; ?></ul></div></div>
  <?php endif; ?>
  <form method="post" action="<?= e(url('admin/tempat.php')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="simpan">
    <input type="hidden" name="id" value="<?= $ubah ? (int) $ubah['id'] : 0 ?>">

    <div class="isian"><label for="nama" class="suara">Nama tempat</label>
      <input type="text" id="nama" name="nama" maxlength="150" value="<?= e($isi['nama']) ?>" required></div>

    <div class="isian"><label for="kota_id" class="suara">Kota</label>
      <select id="kota_id" name="kota_id" required>
        <?php foreach ($daftarKota as $k): ?>
          <option value="<?= (int) $k['id'] ?>"<?= (string) $k['id'] === $isi['kota_id'] ? ' selected' : '' ?>><?= e($k['nama']) ?></option>
        <?php endforeach; ?>
      </select></div>

    <div class="isian"><label for="alamat" class="suara">Nama jalan</label>
      <input type="text" id="alamat" name="alamat" maxlength="255" value="<?= e($isi['alamat']) ?>" required></div>

    <div class="isian"><label for="kategori_id" class="suara">Jenis tempat (untuk filter)</label>
      <select id="kategori_id" name="kategori_id">
        <option value=""<?= $isi['kategori_id'] === '' ? ' selected' : '' ?>>(belum dipilih)</option>
        <?php foreach ($daftarKat as $kt): ?>
          <option value="<?= (int) $kt['id'] ?>"<?= (string) $kt['id'] === $isi['kategori_id'] ? ' selected' : '' ?>><?= e($kt['nama']) ?></option>
        <?php endforeach; ?>
      </select></div>

    <div class="isian"><label for="koordinat" class="suara">Koordinat Google Maps (opsional)</label>
      <input type="text" id="koordinat" name="koordinat" inputmode="decimal" value="<?= e($isi['koordinat']) ?>" placeholder="-5.147700, 119.432700">
      <p class="petunjuk" data-tanpa-suara>Dipakai untuk urutan terdekat/terjauh dan tautan peta. Cara ambil: buka Google Maps, klik kanan pada lokasi tempat, lalu klik angka koordinat di bagian atas menu untuk menyalinnya, dan tempel di sini. Tempat tanpa koordinat tetap tampil, tetapi jaraknya tidak dihitung.</p></div>

    <div class="isian"><label for="deskripsi" class="suara">Deskripsi singkat (opsional)</label>
      <textarea id="deskripsi" name="deskripsi" rows="3"><?= e($isi['deskripsi']) ?></textarea></div>

    <fieldset>
      <legend>Cocok untuk jenis disabilitas berikut</legend>
      <?php foreach ($daftarDis as $d): ?>
        <label class="pilih">
          <input type="checkbox" name="disabilitas[]" value="<?= (int) $d['id'] ?>"<?= in_array((int) $d['id'], $dipilih, true) ? ' checked' : '' ?>>
          <?= ikon($d['ikon']) ?><span><?= e($d['nama']) ?></span>
        </label>
      <?php endforeach; ?>
    </fieldset>

    <?php $fotoTersimpan = daftar_gambar($isi['gambar']); ?>
    <?php if ($fotoTersimpan): ?>
    <fieldset>
      <legend>Foto yang sudah ada</legend>
      <div class="aksi" style="align-items:flex-start">
        <?php foreach ($fotoTersimpan as $n => $f): ?>
          <label class="pilih" style="flex-direction:column;align-items:flex-start;gap:8px">
            <img src="<?= e(url($f)) ?>" alt="Foto <?= $n + 1 ?> tempat ini" style="width:140px;height:100px;object-fit:cover;border:1px solid var(--ungu);border-radius:12px">
            <span><input type="checkbox" name="hapus_gambar[]" value="<?= e($f) ?>"> Hapus foto <?= $n + 1 ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <?php endif; ?>

    <style>
      #foto { width: 100%; min-height: 48px; padding: .55em .85em; font: inherit; color: var(--ungu); background: var(--putih); border: 2px solid var(--ungu); border-radius: 14px; cursor: pointer; }
      #foto:focus-visible { outline: 3px solid var(--biru); outline-offset: 2px; border-color: var(--biru); }
      #foto::file-selector-button { margin-right: 12px; padding: .45em 1em; font: inherit; font-weight: 700; color: var(--putih); background: var(--biru); border: 2px solid var(--biru); border-radius: 999px; cursor: pointer; }
    </style>
    <div class="isian"><label for="foto" class="suara">Foto tempat (opsional, boleh pilih lebih dari satu)</label>
      <input type="file" id="foto" name="foto[]" accept="image/jpeg,image/png,image/webp" multiple>
      <p class="petunjuk" data-tanpa-suara>Format JPG, PNG, atau WebP. Maksimal <?= (int) (FOTO_MAKS_BYTE / 1048576) ?> MB per foto dan <?= FOTO_MAKS_JUMLAH ?> foto per tempat. Jika lebih dari satu foto, gambar bisa digeser di kartu tempat.</p></div>

    <div class="isian"><label for="ver" class="suara">Tanggal terakhir diverifikasi (opsional)</label>
      <input type="date" id="ver" name="terakhir_diverifikasi" value="<?= e($isi['terakhir_diverifikasi']) ?>">
      <p class="petunjuk" data-tanpa-suara>Isi hanya jika Anda sudah mengecek fasilitasnya langsung di tempat tersebut.</p></div>

    <div class="aksi-form">
      <button type="submit" class="tombol"><?= ikon($ubah ? 'i-centang' : 'i-tambah') ?><?= $ubah ? 'Simpan perubahan' : 'Tambah tempat' ?></button>
      <?php if ($ubah): ?><a href="<?= e(url('admin/tempat.php')) ?>">Batal</a><?php endif; ?>
    </div>
  </form>
</div>

<h2>Daftar tempat</h2>
<?php if (!$baris): ?><p>Belum ada tempat.</p><?php else: ?>
<div class="tabel-bungkus">
  <table>
    <caption class="sr-only">Daftar tempat</caption>
    <thead><tr><th scope="col">Tempat</th><th scope="col">Kota</th><th scope="col">Verifikasi</th><th scope="col">Laporan terbuka</th><th scope="col">Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($baris as $r): ?>
      <tr>
        <td><strong><?= e($r['nama']) ?></strong><br><?= e($r['alamat']) ?><br><small><?= e($r['kategori'] ?? 'Jenis tempat belum dipilih') ?> &middot; <?= $r['lat'] !== null ? 'Koordinat ada' : 'Koordinat belum diisi' ?></small></td>
        <td><?= e($r['kota']) ?></td>
        <td><?= $r['terakhir_diverifikasi'] ? e(tgl_id($r['terakhir_diverifikasi'])) : 'Belum' ?></td>
        <td><?= (int) $r['laporan_terbuka'] ?></td>
        <td><div class="aksi">
          <a class="tombol kecil" href="<?= e(url('tempat.php#tempat-' . (int) $r['id'])) ?>"><?= ikon('i-tempat') ?>Lihat</a>
          <a class="tombol kecil biru" href="<?= e(url('admin/tempat.php?ubah=' . (int) $r['id'])) ?>"><?= ikon('i-ubah') ?>Ubah</a>
          <form method="post" action="<?= e(url('admin/tempat.php')) ?>" data-konfirmasi="Hapus tempat ini beserta laporannya? Tindakan ini tidak bisa dibatalkan.">
            <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
            <button type="submit" class="tombol kecil polos"><?= ikon('i-hapus') ?>Hapus</button>
          </form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
