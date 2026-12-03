<?php
/* Menyimpan penilaian suka (1) / tidak suka (-1) / batal (0) untuk satu tempat. Wajib masuk. */
require __DIR__ . '/includes/config.php';

$pdo = db();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    arahkan('tempat.php');
}
$user = wajib_login();
csrf_cek();

$tid   = (int) ($_POST['tempat_id'] ?? 0);
$nilai = (int) ($_POST['nilai'] ?? 0);
$balik = tujuan_aman($_POST['kembali'] ?? '');
$balik = $balik !== '' && str_starts_with($balik, 'tempat.php') ? $balik : 'tempat.php';

$ada = $pdo->prepare('SELECT 1 FROM tempat WHERE id = ?');
$ada->execute([$tid]);
if ($ada->fetch() && in_array($nilai, [1, -1, 0], true)) {
    if ($nilai === 0) {
        $pdo->prepare('DELETE FROM tempat_suka WHERE tempat_id = ? AND user_id = ?')->execute([$tid, $user['id']]);
    } else {
        $pdo->prepare('INSERT INTO tempat_suka (tempat_id, user_id, nilai) VALUES (:t, :u, :n1)
                       ON DUPLICATE KEY UPDATE nilai = :n2')
            ->execute([':t' => $tid, ':u' => $user['id'], ':n1' => $nilai, ':n2' => $nilai]);
    }
} else {
    pesan('Tempat tidak ditemukan.', 'error');
}
arahkan($balik . '#tempat-' . $tid);
