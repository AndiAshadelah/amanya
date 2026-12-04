<?php
declare(strict_types=1);

/* ---------- Dasar ---------- */
function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function arahkan(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function ikon(string $id): string
{
    return '<svg class="ik" aria-hidden="true" focusable="false"><use href="#' . e($id) . '"/></svg>';
}

/* ---------- Pesan singkat (flash) ---------- */
function pesan(string $isi, string $jenis = 'info'): void
{
    $_SESSION['pesan'][] = ['i' => $isi, 'j' => $jenis];
}

function tampil_pesan(): string
{
    if (empty($_SESSION['pesan'])) {
        return '';
    }
    $out = '';
    foreach ($_SESSION['pesan'] as $p) {
        $salah = $p['j'] === 'error';
        $out .= '<div class="pesan" role="' . ($salah ? 'alert' : 'status') . '">'
              . ikon($salah ? 'i-info' : 'i-centang')
              . '<p>' . ($salah ? 'Perhatian: ' : '') . e($p['i']) . '</p></div>';
    }
    unset($_SESSION['pesan']);
    return $out;
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_cek(): void
{
    $t = $_POST['csrf'] ?? '';
    if (!is_string($t) || !hash_equals($_SESSION['csrf'] ?? '', $t)) {
        http_response_code(400);
        exit('Permintaan tidak valid. Kembali, muat ulang halaman, lalu coba lagi.');
    }
}

/* ---------- Kata sandi (disimpan sebagai hash bcrypt) ---------- */
const SANDI_MAKS_BYTE = 72;   // batas bcrypt: lebih dari 72 byte dipotong diam-diam, jadi ditolak saja

function sandi_hash(string $sandi): string
{
    return password_hash($sandi, PASSWORD_DEFAULT);
}

/** Apakah nilai di database sudah berupa hash (bukan teks biasa dari versi lama)? */
function sandi_sudah_hash(string $tersimpan): bool
{
    return (bool) preg_match('~^\$(2[aby]|argon2i|argon2id)\$~', $tersimpan);
}

/** Cocokkan sandi yang diketik dengan isi database. Akun lama (teks biasa) tetap bisa masuk, lalu di-hash otomatis oleh login.php. */
function sandi_cocok(string $diketik, string $tersimpan): bool
{
    return sandi_sudah_hash($tersimpan) ? password_verify($diketik, $tersimpan) : hash_equals($tersimpan, $diketik);
}

/* ---------- Login dan peran ---------- */
function pengguna(): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    $cache = null;
    if (!empty($_SESSION['uid'])) {
        // Dibaca ulang dari database supaya perubahan peran langsung berlaku.
        $s = db()->prepare('SELECT id, nama_lengkap, email, role, created_at FROM users WHERE id = ?');
        $s->execute([(int) $_SESSION['uid']]);
        $row = $s->fetch();
        if ($row) {
            $cache = $row;
        } else {
            unset($_SESSION['uid']);
        }
    }
    return $cache;
}

function alamat_sekarang(): string
{
    $rel = ltrim(substr($_SERVER['SCRIPT_NAME'] ?? '', strlen(BASE_URL)), '/');
    $qs  = $_SERVER['QUERY_STRING'] ?? '';
    return $rel . ($qs !== '' ? '?' . $qs : '');
}

/** Hanya izinkan tujuan relatif di dalam situs ini. */
function tujuan_aman(?string $next): string
{
    $next = (string) $next;
    return preg_match('~^(?:admin/)?[a-z_]+\.php(?:\?[A-Za-z0-9_=&%.,+\[\]\-]*)?$~', $next) ? $next : '';
}

function wajib_login(): array
{
    $u = pengguna();
    if (!$u) {
        pesan('Silakan masuk atau daftar terlebih dahulu.', 'error');
        arahkan('login.php?next=' . rawurlencode(alamat_sekarang()));
    }
    return $u;
}

/** Pengecekan peran di server pada SETIAP halaman admin. */
function wajib_admin(): array
{
    $u = wajib_login();
    if ($u['role'] !== 'admin') {
        http_response_code(403);
        exit('Akses ditolak. Halaman ini khusus admin.');
    }
    return $u;
}

/* ---------- Tema tampilan ---------- */
const TEMA_DAFTAR = ['aksesibel' => 'ramah buta warna', 'warna' => 'berwarna'];

/** Tema yang dipilih pengunjung (disimpan di cookie oleh tema.php). Bawaan: aksesibel. */
function tema_sekarang(): string
{
    $t = $_COOKIE['amanya_tema'] ?? '';
    return is_string($t) && isset(TEMA_DAFTAR[$t]) ? $t : 'aksesibel';
}

/* ---------- Peta dan jarak ---------- */
/** Koordinat tempat (lat,lng) jika ada, jika tidak: nama + alamat + kota. */
function peta_kueri(array $t): string
{
    if (($t['lat'] ?? null) !== null && ($t['lng'] ?? null) !== null && $t['lat'] !== '' && $t['lng'] !== '') {
        return (float) $t['lat'] . ',' . (float) $t['lng'];
    }
    return $t['nama'] . ', ' . $t['alamat'] . ', ' . ($t['kota_nama'] ?? 'Makassar');
}

function gmaps_cari(array $t): string
{
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(peta_kueri($t));
}

function gmaps_rute(array $t): string
{
    return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode(peta_kueri($t));
}

/** 0,4 km -> "400 m"; 2,34 km -> "2,3 km". */
function format_jarak(float $km): string
{
    if ($km < 1) {
        return (int) (round($km * 10) * 100) . ' m';
    }
    return number_format($km, $km < 10 ? 1 : 0, ',', '.') . ' km';
}

/** Jenis tempat (tempat makan, ibadah, dst.): ikon + teks. */
function lencana_kategori(array $t): string
{
    if (empty($t['kategori_nama'])) {
        return '';
    }
    return '<span class="lencana">' . ikon($t['kategori_ikon']) . '<span>' . e($t['kategori_nama']) . '</span></span>';
}

/* ---------- Tanggal ---------- */
function tgl_id(?string $tanggal): string
{
    $t = $tanggal ? strtotime($tanggal) : false;
    if (!$t) {
        return '';
    }
    $bln = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return date('j', $t) . ' ' . $bln[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}

function tanggal_valid(string $d): bool
{
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x !== false && $x->format('Y-m-d') === $d;
}

/* ---------- Gambar (path di folder assets/img/) ---------- */
function gambar_valid(string $p): bool
{
    return (bool) preg_match('~^assets/img/[A-Za-z0-9_\-./]+$~', $p) && !str_contains($p, '..');
}

function daftar_gambar(?string $teks): array
{
    $out = [];
    foreach (preg_split('/\R/', (string) $teks) ?: [] as $baris) {
        $baris = trim($baris);
        if ($baris !== '' && gambar_valid($baris)) {
            $out[] = $baris;
        }
    }
    return $out;
}

function tag_gambar(string $path, string $alt): string
{
    return '<img src="' . e(url($path)) . '" alt="' . e($alt) . '" loading="lazy">';
}

/** Kotak penanda tempat gambar. Ganti dengan gambar Anda lewat path di database / admin. */
function kotak_kosong(): string
{
    return '<div class="kosong" role="img" aria-label="Gambar belum ditambahkan">' . ikon('i-gambar')
         . '<span>Gambar belum ditambahkan</span></div>';
}

/* ---------- Komponen ---------- */
/** Tempat logo di samping tulisan AmanYa. Isi LOGO_SITUS di config.php. */
function logo_situs(): string
{
    if (LOGO_SITUS !== '' && gambar_valid(LOGO_SITUS)) {
        return '<span class="logo-kotak">' . tag_gambar(LOGO_SITUS, '') . '</span>';
    }
    return '<span class="logo-kotak" aria-hidden="true"></span>';
}

/** Gambar yang bisa digeser kiri-kanan. $slide = daftar potongan HTML. */
function geser(array $slide, string $label): string
{
    $n  = count($slide);
    $id = 'g' . bin2hex(random_bytes(3));
    $h  = '<div class="geser" data-geser role="region" aria-roledescription="carousel" aria-label="' . e($label) . '">'
        . '<div class="geser-jalur" id="' . $id . '" tabindex="0">';
    foreach (array_values($slide) as $i => $s) {
        $h .= '<div class="geser-isi" role="group" aria-roledescription="slide" aria-label="' . ($i + 1) . ' dari ' . $n . '">' . $s . '</div>';
    }
    $h .= '</div>';
    if ($n > 1) {
        $h .= '<div class="geser-ui">'
            . '<button type="button" class="bulat" data-sebelum aria-controls="' . $id . '" aria-label="Gambar sebelumnya">' . ikon('i-kiri') . '</button>'
            . '<span class="geser-info" data-info aria-live="polite">1 / ' . $n . '</span>'
            . '<button type="button" class="bulat" data-sesudah aria-controls="' . $id . '" aria-label="Gambar berikutnya">' . ikon('i-kanan') . '</button>'
            . '</div>';
    }
    return $h . '</div>';
}

/** Jenis disabilitas: ikon + teks (tidak hanya warna). */
function lencana(array $d): string
{
    return '<span class="lencana">' . ikon($d['ikon']) . '<span>' . e($d['nama']) . '</span></span>';
}

/** Formulir pelaporan (dipakai di popup dan di halaman lapor.php). */
function form_lapor(?array $tempat, array $opsi): string
{
    $h  = '<form method="post" action="' . e(url('lapor.php')) . '" class="form-lapor" data-form-lapor>' . csrf_field();
    $h .= '<input type="hidden" name="tempat_id" value="' . ($tempat ? (int) $tempat['id'] : '') . '">';
    $h .= '<p>Tempat: <strong data-nama-tempat>' . ($tempat ? e($tempat['nama']) : '') . '</strong></p>';
    $h .= '<fieldset><legend>Tempat ini tidak cocok untuk siapa?</legend><div data-opsi>';
    foreach ($opsi as $o) {
        $h .= '<label class="pilih"><input type="checkbox" name="disabilitas[]" value="' . (int) $o['id'] . '">'
            . ikon($o['ikon']) . '<span>' . e($o['nama']) . '</span></label>';
    }
    $h .= '</div>'
        . '<label class="pilih"><input type="checkbox" name="yang_lain" value="1">' . ikon('i-info') . '<span>Yang lain</span></label>'
        . '</fieldset>';
    $h .= '<div class="isian"><label for="alasan-' . ($tempat ? 'x' : 'p') . '" class="suara">Alasan (wajib diisi jika memilih &quot;Yang lain&quot;)</label>'
        . '<textarea id="alasan-' . ($tempat ? 'x' : 'p') . '" name="alasan" rows="4" maxlength="500"></textarea></div>';
    $h .= '<button type="submit" class="tombol">' . ikon('i-bendera') . 'Kirim laporan</button></form>';
    return $h;
}

require_once __DIR__ . '/surat.php';

/** Tabel permintaan atur ulang kata sandi lewat admin (dipakai saat email belum aktif). Dibuat otomatis bila belum ada,
 *  jadi database yang sudah berjalan tidak perlu diimpor ulang. */
function permintaan_sandi_siap(PDO $pdo): void
{
    $pdo->exec('CREATE TABLE IF NOT EXISTS permintaan_sandi (
        id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id    INT UNSIGNED NOT NULL,
        selesai    TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB');
}
