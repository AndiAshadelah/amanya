# AmanYa - panduan hosting (dengan email lupa kata sandi, status laporan, dan laporan baru ke admin)

Panduan ini memakai **Railway** (aplikasi PHP lewat `Dockerfile` + database MySQL) dan **Brevo** (pengirim email lewat HTTPS). Pilihan ini dibuat karena
dokumentasi Railway menyatakan SMTP hanya tersedia di paket Pro ke atas dan paket Free/Trial/Hobby harus memakai layanan email berbasis API HTTPS
(https://docs.railway.com/networking/outbound-networking). Kode AmanYa sudah mendukung itu (`MAIL_MODE=brevo`). Jika kamu memakai hosting lain,
lihat bagian "Hosting lain" di bawah.

## 1. Siapkan pengirim email (Brevo)
1. Daftar di brevo.com. Paket gratisnya membatasi 300 email per hari (https://help.brevo.com/hc/en-us/articles/208580669).
2. Di Brevo, tambahkan dan **verifikasi alamat pengirim** (menu Senders). Alamat ini nanti jadi `MAIL_DARI`.
3. Buat **API key** (menu SMTP & API > API Keys). Simpan, jangan dibagikan dan jangan ditulis di kode.
Catatan: email yang dikirim dari alamat gratis (mis. @gmail.com) lebih mudah masuk spam dibanding dari domain milik sendiri. Ini kesimpulan umum,
bukan hasil uji di proyek ini; uji dulu ke beberapa email dan periksa folder spam.

## 2. Taruh kode di GitHub
Jadikan repositori **Private**. Berkas `amanya.sql` berisi data awal termasuk email dan hash kata sandi admin. `.gitignore` bawaan sudah menahan berkas rahasia.
Setelah live, **ganti kata sandi admin** karena kata sandi lamanya pernah ada di riwayat Git.

## 3. Buat proyek di Railway
1. New Project > Deploy from GitHub repo > pilih repo AmanYa. Railway akan memakai `Dockerfile` di folder utama.
2. Di proyek yang sama: New > Database > MySQL.
3. Buka layanan web AmanYa > Variables, lalu isi (nama layanan database dianggap `MySQL`; sesuaikan jika namamu beda):

```
MYSQLHOST=${{MySQL.MYSQLHOST}}
MYSQLPORT=${{MySQL.MYSQLPORT}}
MYSQLUSER=${{MySQL.MYSQLUSER}}
MYSQLPASSWORD=${{MySQL.MYSQLPASSWORD}}
MYSQLDATABASE=${{MySQL.MYSQLDATABASE}}

MAIL_MODE=brevo
MAIL_API_KEY=<API key Brevo>
MAIL_DARI=<alamat pengirim yang sudah diverifikasi di Brevo>
MAIL_NAMA=AmanYa
MAIL_URL_SITUS=https://<domain Railway kamu>
# opsional: penerima email "ada laporan baru". Kosong = semua akun admin di database
MAIL_ADMIN=
```
4. Settings > Networking > Generate Domain. Salin alamatnya ke `MAIL_URL_SITUS` (tanpa garis miring di akhir). Alamat ini dipakai untuk tautan di dalam email.

## 4. Isi database (sekali saja)
Impor `amanya.sql` ke database MySQL Railway. Cara yang umum: ambil alamat koneksi publik dari tab Connect layanan MySQL, lalu dari komputermu:

```
mysql -h <HOST> -P <PORT> -u <USER> -p <NAMA_DATABASE> < amanya.sql
```
Berkas ini sudah memuat struktur versi terbaru (tabel `reset_password`, kategori, suka) beserta data tempat dan berita kamu. Jangan diimpor dua kali. Rincian tab Connect
bisa sedikit berbeda dari yang kutulis; ikuti tampilan di dashboard Railway.

## 5. Foto unggahan agar tidak hilang (disarankan)
Disk container Railway tidak permanen: foto yang diunggah admin hilang saat deploy ulang. Solusinya: layanan web > Settings > Volumes > pasang Volume dengan
mount path `/var/www/html/assets/img`. Saat start, `docker/entrypoint.sh` mengisi Volume kosong dengan foto bawaan tanpa menimpa foto yang sudah ada.

## 6. Cek hasilnya
1. Buka situs, daftar akun baru memakai emailmu sendiri. Email sambutan harus masuk.
2. Di halaman Masuk pilih "Lupa kata sandi?", masukkan emailmu, buka tautan di email, buat kata sandi baru, lalu masuk.
3. Masuk sebagai user, kirim laporan pada satu tempat. User menerima konfirmasi, dan admin menerima "Laporan baru masuk".
4. Masuk sebagai admin > Laporan > pilih "Terima laporan" atau "Tolak laporan". Pelapor menerima emailnya.
Jika email tidak masuk: periksa folder spam, lalu tab Logs di Railway (cari `[AmanYa email] GAGAL`). Pesan `HTTP 401/403` berarti API key atau pengirim belum benar.

## Hosting lain
- **Hosting PHP biasa (cPanel/Niagahoster/dll.)**: upload isi folder, impor `amanya.sql` lewat phpMyAdmin, ubah `includes/config.php` untuk database. Untuk email, buat berkas
  `includes/email_config.local.php` berisi `define('MAIL_MODE','brevo'); define('MAIL_API_KEY','...'); define('MAIL_DARI','...'); define('MAIL_URL_SITUS','https://...');`
  (atau `smtp` bila hostingmu mengizinkan SMTP keluar). Pastikan `assets/img` bisa ditulisi untuk unggah foto.
- **InfinityFree**: forum resminya menyebut `mail()` sangat dibatasi dan hanya port SMTP 587 yang terbuka
  (https://forum.infinityfree.com/t/is-outbound-smtp-allowed-on-the-free-hosting-plan/122119; jawaban itu dari bot forum, jadi belum tentu final). Aku belum menguji AmanYa di sana.
- **Resend** (`MAIL_MODE=resend`) juga didukung dan direkomendasikan Railway, tetapi memerlukan domain milik sendiri yang diverifikasi (ini pemahamanku, belum kuperiksa di dokumentasinya).
- Email "akun Anda baru saja masuk" dimatikan bawaan agar tidak menghabiskan jatah harian. Nyalakan dengan `MAIL_NOTIF_MASUK=1`.
