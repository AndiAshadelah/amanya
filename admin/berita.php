<?php
require dirname(__DIR__) . '/includes/config.php';
$admin = wajib_admin();
$pdo   = db();

/* ---------- Pengaturan unggah foto ---------- */
const FOTO_MAKS_BYTE = 2 * 1024 * 1024;   // maksimal 2 MB
const FOTO_JENIS     = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

/** Hapus file foto dari assets/img/. Hanya file hasil unggahan formulir (nama tYYMMDD-xxxxxxxxxxxx.ext)
 *  yang ikut dihapus dari server; file yang Anda taruh sendiri di folder itu tidak disentuh. */
function hapus_berkas_foto(string $path): void
{
    if (!gambar_valid($path) || !preg_match('~^assets/img/t\d{6}-[0-9a-f]{12}\.(jpg|png|webp)$~', $path)) { return; }
    $lengkap = dirname(__DIR__) . '/' . $path;
    if (is_file($lengkap)) { @unlink($lengkap); }
}

/* ---------- Hapus ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    csrf_cek();
    $hid = (int) ($_POST['id'] ?? 0);
    $g   = $pdo->prepare('SELECT gambar FROM berita WHERE id = ?');
    $g->execute([$hid]);
    hapus_berkas_foto((string) $g->fetchColumn());
    $pdo->prepare('DELETE FROM berita WHERE id = ?')->execute([$hid]);
    pesan('Berita dihapus.');
    arahkan('admin/berita.php');
}

/* ---------- Simpan (tambah / ubah) ---------- */
$galat = [];
$ubah  = null;
$id    = (int) ($_GET['ubah'] ?? $_POST['id'] ?? 0);
$isi   = ['judul' => '', 'ringkasan' => '', 'isi' => '', 'gambar' => '', 'tanggal' => date('Y-m-d')];

if ($id) {
    $s = $pdo->prepare('SELECT * FROM berita WHERE id = ?');
    $s->execute([$id]);
    $ubah = $s->fetch() ?: null;
    if ($ubah) {
        foreach ($isi as $k => $_) {
            $isi[$k] = (string) ($ubah[$k] ?? '');
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'simpan') {
    csrf_cek();
    foreach (array_keys($isi) as $k) {
        if ($k === 'gambar') { continue; }   // foto diatur lewat unggah, bukan lewat teks
        $isi[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    if ($isi['judul'] === '' || mb_strlen($isi['judul']) > 200) { $galat[] = 'Judul wajib diisi (maksimal 200 karakter).'; }
    if ($isi['ringkasan'] === '' || mb_strlen($isi['ringkasan']) > 300) { $galat[] = 'Ringkasan wajib diisi (maksimal 300 karakter).'; }
    if ($isi['isi'] === '') { $galat[] = 'Isi berita wajib diisi.'; }
    if (!tanggal_valid($isi['tanggal'])) { $galat[] = 'Tanggal tidak valid.'; }

    /* ----- Foto: pertahankan, ganti, atau hapus ----- */
    $fotoLama  = $ubah ? (string) $ubah['gambar'] : '';
    $fotoLama  = gambar_valid($fotoLama) ? $fotoLama : '';
    $fotoBaru  = '';
    $buangLama = $fotoLama !== '' && isset($_POST['hapus_gambar']);
    $f         = $_FILES['foto'] ?? null;
    if ($f && is_string($f['name'] ?? null) && ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $nm = (string) $f['name'];
        if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > FOTO_MAKS_BYTE) {
            $galat[] = 'Foto "' . $nm . '" terlalu besar (maksimal ' . (FOTO_MAKS_BYTE / 1048576) . ' MB).';
        } elseif ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            $galat[] = 'Foto "' . $nm . '" gagal diunggah. Coba lagi.';
        } else {
            $info = @getimagesize($f['tmp_name']);
            $mime = $info['mime'] ?? '';
            if (!$info || !isset(FOTO_JENIS[$mime])) {
                $galat[] = 'File "' . $nm . '" bukan foto yang didukung (hanya JPG, PNG, atau WebP).';
            } elseif (!is_writable(dirname(__DIR__) . '/assets/img')) {
                $galat[] = 'Folder assets/img tidak bisa ditulisi oleh server. Periksa izin folder di hosting.';
            } else {
                $tujuan = 'assets/img/t' . date('ymd') . '-' . bin2hex(random_bytes(6)) . '.' . FOTO_JENIS[$mime];
                if (move_uploaded_file($f['tmp_name'], dirname(__DIR__) . '/' . $tujuan)) {
                    $fotoBaru = $tujuan;
                } else {
                    $galat[] = 'Foto gagal disimpan di server.';
                }
            }
        }
    }
    if ($galat && $fotoBaru !== '') { hapus_berkas_foto($fotoBaru); $fotoBaru = ''; }
    // Foto baru menggantikan yang lama; kalau tidak ada foto baru, yang lama dipertahankan kecuali dicentang hapus
    $isi['gambar'] = $fotoBaru !== '' ? $fotoBaru : ($buangLama ? '' : $fotoLama);

    if (!$galat) {
        if ($ubah) {
            $pdo->prepare('UPDATE berita SET judul=?, ringkasan=?, isi=?, gambar=?, tanggal=? WHERE id=?')
                ->execute([$isi['judul'], $isi['ringkasan'], $isi['isi'], $isi['gambar'], $isi['tanggal'], $ubah['id']]);
            if ($fotoLama !== '' && $fotoLama !== $isi['gambar']) { hapus_berkas_foto($fotoLama); }
            pesan('Berita diperbarui.');
        } else {
            $pdo->prepare('INSERT INTO berita (judul, ringkasan, isi, gambar, tanggal, penulis_id) VALUES (?,?,?,?,?,?)')
                ->execute([$isi['judul'], $isi['ringkasan'], $isi['isi'], $isi['gambar'], $isi['tanggal'], $admin['id']]);
            pesan('Berita ditambahkan.');
        }
        arahkan('admin/berita.php');
    }
}

$baris = $pdo->query('SELECT id, judul, tanggal FROM berita ORDER BY tanggal DESC, id DESC')->fetchAll();

$judul      = 'Kelola berita';
$areaAdmin  = true;
$aktifAdmin = 'berita';
require dirname(__DIR__) . '/includes/header.php';
?>
<h1>Kelola berita</h1>

<div class="kartu form-kartu lebar" style="margin-bottom:32px">
  <h2 class="h3"><?= $ubah ? 'Ubah berita' : 'Tambah berita' ?></h2>
  <?php if ($galat): ?>
    <div class="pesan" role="alert"><?= ikon('i-info') ?><div><p>Perhatian, mohon periksa isian berikut:</p><ul>
      <?php foreach ($galat as $g): ?><li><?= e($g) ?></li><?php endforeach; ?></ul></div></div>
  <?php endif; ?>
  <form method="post" action="<?= e(url('admin/berita.php')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="simpan">
    <input type="hidden" name="id" value="<?= $ubah ? (int) $ubah['id'] : 0 ?>">
    <div class="isian"><label for="judul-b" class="suara">Judul</label>
      <input type="text" id="judul-b" name="judul" maxlength="200" value="<?= e($isi['judul']) ?>" required></div>
    <div class="isian"><label for="ringkasan" class="suara">Ringkasan (tampil di daftar berita)</label>
      <textarea id="ringkasan" name="ringkasan" rows="2" maxlength="300" required><?= e($isi['ringkasan']) ?></textarea></div>
    <div class="isian"><label for="isi" class="suara">Isi berita (pisahkan paragraf dengan satu baris kosong)</label>
      <textarea id="isi" name="isi" rows="8" required><?= e($isi['isi']) ?></textarea></div>
    <div class="isian"><label for="tanggal" class="suara">Tanggal</label>
      <input type="date" id="tanggal" name="tanggal" value="<?= e($isi['tanggal']) ?>" required></div>
    <?php if (gambar_valid($isi['gambar'])): ?>
    <fieldset>
      <legend>Foto yang sudah ada</legend>
      <label class="pilih" style="flex-direction:column;align-items:flex-start;gap:8px">
        <img src="<?= e(url($isi['gambar'])) ?>" alt="Foto berita ini" style="width:200px;height:120px;object-fit:cover;border:1px solid var(--ungu);border-radius:12px">
        <span><input type="checkbox" name="hapus_gambar" value="1"> Hapus foto ini</span>
      </label>
    </fieldset>
    <?php endif; ?>

    <style>
      #foto { width: 100%; min-height: 48px; padding: .55em .85em; font: inherit; color: var(--ungu); background: var(--putih); border: 2px solid var(--ungu); border-radius: 14px; cursor: pointer; }
      #foto:focus-visible { outline: 3px solid var(--biru); outline-offset: 2px; border-color: var(--biru); }
      #foto::file-selector-button { margin-right: 12px; padding: .45em 1em; font: inherit; font-weight: 700; color: var(--putih); background: var(--biru); border: 2px solid var(--biru); border-radius: 999px; cursor: pointer; }
    </style>
    <div class="isian"><label for="foto" class="suara">Foto berita (opsional)</label>
      <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
      <p class="petunjuk" data-tanpa-suara>Format JPG, PNG, atau WebP, maksimal <?= (int) (FOTO_MAKS_BYTE / 1048576) ?> MB. Jika sudah ada foto, memilih foto baru akan menggantikannya.</p></div>
    <div class="aksi-form">
      <button type="submit" class="tombol"><?= ikon($ubah ? 'i-centang' : 'i-tambah') ?><?= $ubah ? 'Simpan perubahan' : 'Tambah berita' ?></button>
      <?php if ($ubah): ?><a href="<?= e(url('admin/berita.php')) ?>">Batal</a><?php endif; ?>
    </div>
  </form>
</div>

<h2>Daftar berita</h2>
<?php if (!$baris): ?><p>Belum ada berita.</p><?php else: ?>
<div class="tabel-bungkus">
  <table>
    <caption class="sr-only">Daftar berita</caption>
    <thead><tr><th scope="col">Judul</th><th scope="col">Tanggal</th><th scope="col">Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($baris as $r): ?>
      <tr>
        <td><?= e($r['judul']) ?></td>
        <td><?= e(tgl_id($r['tanggal'])) ?></td>
        <td><div class="aksi">
          <a class="tombol kecil" href="<?= e(url('berita_detail.php?id=' . (int) $r['id'])) ?>"><?= ikon('i-berita') ?>Lihat</a>
          <a class="tombol kecil biru" href="<?= e(url('admin/berita.php?ubah=' . (int) $r['id'])) ?>"><?= ikon('i-ubah') ?>Ubah</a>
          <form method="post" action="<?= e(url('admin/berita.php')) ?>" data-konfirmasi="Hapus berita ini? Tindakan ini tidak bisa dibatalkan.">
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
