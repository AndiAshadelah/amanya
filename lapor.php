<?php
require __DIR__ . '/includes/config.php';

$pdo  = db();
$user = wajib_login();   // belum login -> otomatis ke halaman masuk

function muat_tempat(PDO $pdo, int $id): ?array
{
    $s = $pdo->prepare('SELECT id, nama FROM tempat WHERE id = ?');
    $s->execute([$id]);
    $t = $s->fetch();
    if (!$t) {
        return null;
    }
    $q = $pdo->prepare('SELECT j.id, j.nama, j.ikon FROM tempat_disabilitas td
                        JOIN jenis_disabilitas j ON j.id = td.disabilitas_id WHERE td.tempat_id = ? ORDER BY j.nama');
    $q->execute([$id]);
    $t['opsi'] = $q->fetchAll();
    return $t;
}

/* ---------- Kirim laporan ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $tid = (int) ($_POST['tempat_id'] ?? 0);
    $t   = muat_tempat($pdo, $tid);
    if (!$t) {
        pesan('Tempat tidak ditemukan.', 'error');
        arahkan('tempat.php');
    }

    $sah    = array_map('intval', array_column($t['opsi'], 'id'));
    $dipilih = array_values(array_unique(array_intersect(array_map('intval', (array) ($_POST['disabilitas'] ?? [])), $sah)));
    $lain   = empty($_POST['yang_lain']) ? 0 : 1;
    $alasan = trim((string) ($_POST['alasan'] ?? ''));

    $salah = null;
    if (!$dipilih && !$lain) {
        $salah = 'Pilih minimal satu jenis disabilitas, atau pilih "Yang lain".';
    } elseif ($lain && $alasan === '') {
        $salah = 'Jika memilih "Yang lain", tuliskan alasannya.';
    } elseif (mb_strlen($alasan) > 500) {
        $salah = 'Alasan terlalu panjang (maksimal 500 karakter).';
    } else {
        $c = $pdo->prepare('SELECT COUNT(*) FROM laporan WHERE user_id = ? AND created_at > (NOW() - INTERVAL 1 HOUR)');
        $c->execute([$user['id']]);
        if ((int) $c->fetchColumn() >= 5) {
            $salah = 'Anda sudah mengirim banyak laporan dalam satu jam terakhir. Coba lagi nanti.';
        }
    }
    if ($salah) {
        pesan($salah, 'error');
        arahkan('lapor.php?tempat=' . $tid);
    }

    $pdo->beginTransaction();
    $pdo->prepare('INSERT INTO laporan (tempat_id, user_id, yang_lain, alasan) VALUES (?, ?, ?, ?)')
        ->execute([$tid, $user['id'], $lain, $alasan]);
    $lid = (int) $pdo->lastInsertId();
    $ins = $pdo->prepare('INSERT INTO laporan_disabilitas (laporan_id, disabilitas_id) VALUES (?, ?)');
    foreach ($dipilih as $did) {
        $ins->execute([$lid, $did]);
    }
    $pdo->commit();

    // Email konfirmasi ke pelapor dan pemberitahuan ke admin (gagal kirim tidak membatalkan laporan)
    $namaJenis = [];
    foreach ($t['opsi'] as $o) {
        if (in_array((int) $o['id'], $dipilih, true)) {
            $namaJenis[] = $o['nama'];
        }
    }
    $terkirim = surat_laporan_terkirim($user, $t['nama'], $namaJenis, (bool) $lain, $alasan);
    surat_laporan_baru_admin($user, $t['nama'], $namaJenis, (bool) $lain, $alasan);   // beri tahu admin

    pesan('Terima kasih, laporan Anda sudah terkirim dan akan diperiksa admin.' . ($terkirim ? ' Konfirmasi sudah dikirim ke email Anda.' : ''));
    arahkan('tempat.php#tempat-' . $tid);
}

/* ---------- Tampilkan formulir (tanpa popup) ---------- */
$t = muat_tempat($pdo, (int) ($_GET['tempat'] ?? 0));
if (!$t) {
    pesan('Tempat tidak ditemukan.', 'error');
    arahkan('tempat.php');
}

$judul = 'Laporkan ketidaksesuaian';
$aktif = 'tempat';
require __DIR__ . '/includes/header.php';
?>
<div class="kartu form-kartu">
  <h1>Laporkan ketidaksesuaian</h1>
  <?= form_lapor($t, $t['opsi']) ?>
  <p style="margin-top:16px" data-tanpa-suara><a href="<?= e(url('tempat.php#tempat-' . (int) $t['id'])) ?>"><?= ikon('i-kiri') ?> Kembali ke Tempat</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
