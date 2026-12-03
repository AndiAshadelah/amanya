/* AmanYa - JavaScript
 * Isi: (1) tombol suara (satu per baris/paragraf), (2) geser gambar, (3) popup laporan, lokasi saya (GPS),
 *      (4) menu di layar kecil, (5) konfirmasi hapus.
 * Halaman tetap bisa dipakai tanpa file ini; JavaScript hanya menambah fitur. */
(function () {
  'use strict';

  var doc = document;
  doc.documentElement.classList.add('js');
  var kurangGerak = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var NS = 'http://www.w3.org/2000/svg';

  function buatIkon(id) {
    var s = doc.createElementNS(NS, 'svg');
    s.setAttribute('class', 'ik');
    s.setAttribute('aria-hidden', 'true');
    s.setAttribute('focusable', 'false');
    var u = doc.createElementNS(NS, 'use');
    u.setAttribute('href', '#' + id);
    s.appendChild(u);
    return s;
  }

  /* ============================================================
   * 1. SUARA (Web Speech API bawaan browser)
   * ============================================================ */
  var sintesis = window.speechSynthesis;
  var didukung = !!(sintesis && window.SpeechSynthesisUtterance);
  var suara = null;      // suara bahasa Indonesia, jika ada di perangkat
  var aktif = null;      // tombol yang sedang berbunyi
  var sudahPeringatan = false;
  var bar = doc.getElementById('bar-suara');
  var infoEl = doc.getElementById('info-suara');
  var hentiBtn = doc.getElementById('henti-suara');

  function muatSuara() {
    if (!didukung) { return; }
    var daftar = sintesis.getVoices();
    suara = null;
    for (var i = 0; i < daftar.length; i++) {
      if (/^id([-_]|$)/i.test(daftar[i].lang)) { suara = daftar[i]; break; }
    }
  }

  function setTombol(btn, bunyi) {
    btn.setAttribute('aria-pressed', bunyi ? 'true' : 'false');
    var u = btn.querySelector('use');
    if (u) { u.setAttribute('href', bunyi ? '#i-henti' : '#i-suara'); }
  }

  function reset() {
    if (aktif) { setTombol(aktif, false); aktif = null; }
    if (bar) { bar.hidden = true; }
    if (infoEl) { infoEl.textContent = ''; }
  }

  function henti() {
    if (!didukung) { return; }
    sintesis.cancel();
    reset();
  }

  /* Pecah teks panjang supaya tidak terpotong di sebagian browser. */
  function pecah(teks) {
    var bagian = teks.match(/[^.!?;:]+[.!?;:]*\s*/g) || [teks];
    var hasil = [], kini = '';
    bagian.forEach(function (b) {
      if ((kini + b).length > 180 && kini) { hasil.push(kini); kini = b; } else { kini += b; }
    });
    if (kini.trim()) { hasil.push(kini); }
    return hasil;
  }

  function bicara(teks, btn) {
    if (!didukung) { return; }
    var sama = aktif === btn;
    henti();
    if (sama) { return; }
    teks = String(teks).replace(/\s+/g, ' ').trim();
    if (!teks) { return; }

    aktif = btn;
    setTombol(btn, true);
    if (bar) { bar.hidden = false; }
    if (!suara && !sudahPeringatan && infoEl) {
      infoEl.textContent = 'Perangkat ini tidak punya suara bahasa Indonesia, jadi pelafalan bisa kurang tepat.';
      sudahPeringatan = true;
    }
    var potongan = pecah(teks);
    potongan.forEach(function (p, i) {
      var u = new SpeechSynthesisUtterance(p);
      u.lang = 'id-ID';
      u.rate = 0.95;
      if (suara) { u.voice = suara; }
      if (i === potongan.length - 1) {
        u.onend = u.onerror = function () { if (aktif === btn) { reset(); } };
      }
      sintesis.speak(u);
    });
  }

  function buatTombol(label) {
    var b = doc.createElement('button');
    b.type = 'button';
    b.className = 'btn-suara';
    b.setAttribute('aria-label', label);
    b.setAttribute('aria-pressed', 'false');
    b.appendChild(buatIkon('i-suara'));
    return b;
  }

  /* Satu blok teks (judul, paragraf, label) = SATU tombol suara, walaupun isinya
   * terdiri dari beberapa kalimat. Tombol membacakan seluruh blok. */
  var PILIH = 'main h1, main h2, main h3, main p, main legend, main label.suara, ' +
              'footer p, dialog h2, dialog p, dialog legend, dialog label.suara';

  function pasang(akar) {
    if (!didukung) { return; }
    Array.prototype.forEach.call((akar || doc).querySelectorAll(PILIH), function (el) {
      if (el.dataset.suaraSelesai || el.closest('[data-tanpa-suara]') || el.closest('.baris-suara') || el.closest('.sr-only')) { return; }
      if (!el.textContent.trim()) { return; }
      el.dataset.suaraSelesai = '1';

      var btn = buatTombol('Dengarkan teks ini');
      /* Teks dibaca saat diklik (bukan saat halaman dimuat), karena isi popup diubah oleh skrip. */
      btn.addEventListener('click', function () { bicara(el.textContent, btn); });

      /* Paragraf dan legend: tombol ikut di ujung teks. Judul dan label: tombol di samping. */
      if (el.tagName === 'P' || el.tagName === 'LEGEND') {
        el.appendChild(doc.createTextNode(' '));
        el.appendChild(btn);
        return;
      }
      var baris = doc.createElement('div');
      baris.className = 'baris-suara';
      el.parentNode.insertBefore(baris, el);
      baris.appendChild(el);
      baris.appendChild(btn);
    });
  }

  if (didukung) {
    muatSuara();
    if (sintesis.addEventListener) { sintesis.addEventListener('voiceschanged', muatSuara); }
    pasang(doc);
    if (hentiBtn) { hentiBtn.addEventListener('click', henti); }
    doc.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') { henti(); } });
    window.addEventListener('pagehide', henti);
  } else {
    doc.documentElement.classList.add('tanpa-suara');
  }

  /* ============================================================
   * 2. GESER GAMBAR (kiri-kanan)
   * ============================================================ */
  function pasangGeser(akar) {
    var jalur = akar.querySelector('.geser-jalur');
    if (!jalur) { return; }
    var n = jalur.children.length;
    if (n < 2) { return; }
    var sebelum = akar.querySelector('[data-sebelum]');
    var sesudah = akar.querySelector('[data-sesudah]');
    var info = akar.querySelector('[data-info]');

    function kini() { return Math.round(jalur.scrollLeft / jalur.clientWidth); }
    function ke(i) {
      i = (i + n) % n;
      jalur.scrollTo({ left: i * jalur.clientWidth, behavior: kurangGerak ? 'auto' : 'smooth' });
    }
    function perbarui() {
      var c = Math.max(0, Math.min(n - 1, kini()));
      if (info) { info.textContent = (c + 1) + ' / ' + n; }
    }
    if (sebelum) { sebelum.addEventListener('click', function () { ke(kini() - 1); }); }
    if (sesudah) { sesudah.addEventListener('click', function () { ke(kini() + 1); }); }
    var t;
    jalur.addEventListener('scroll', function () { window.clearTimeout(t); t = window.setTimeout(perbarui, 60); });
    jalur.addEventListener('keydown', function (ev) {
      if (ev.key === 'ArrowLeft') { ev.preventDefault(); ke(kini() - 1); }
      if (ev.key === 'ArrowRight') { ev.preventDefault(); ke(kini() + 1); }
    });
    window.addEventListener('resize', function () { jalur.scrollLeft = kini() * jalur.clientWidth; });
  }
  Array.prototype.forEach.call(doc.querySelectorAll('[data-geser]'), pasangGeser);

  /* ============================================================
   * 3. POPUP LAPORAN (hanya ada di halaman Tempat jika sudah login)
   * ============================================================ */
  var dlg = doc.getElementById('dlg-lapor');
  if (dlg && typeof dlg.showModal === 'function') {
    var form = dlg.querySelector('[data-form-lapor]');

    function isiForm(a) {
      form.reset();
      form.querySelector('[name=tempat_id]').value = a.getAttribute('data-id');
      dlg.querySelector('[data-nama-tempat]').textContent = a.getAttribute('data-nama');
      var kotak = dlg.querySelector('[data-opsi]');
      kotak.textContent = '';
      var opsi = [];
      try { opsi = JSON.parse(a.getAttribute('data-opsi') || '[]'); } catch (e) { opsi = []; }
      opsi.forEach(function (o) {
        var label = doc.createElement('label');
        label.className = 'pilih';
        var cb = doc.createElement('input');
        cb.type = 'checkbox';
        cb.name = 'disabilitas[]';
        cb.value = o.id;
        var teks = doc.createElement('span');
        teks.textContent = o.nama;
        label.appendChild(cb);
        label.appendChild(buatIkon(o.ikon));
        label.appendChild(teks);
        kotak.appendChild(label);
      });
    }

    Array.prototype.forEach.call(doc.querySelectorAll('[data-lapor]'), function (a) {
      a.addEventListener('click', function (ev) {
        ev.preventDefault();
        isiForm(a);
        henti();
        dlg.showModal();
      });
    });
    Array.prototype.forEach.call(dlg.querySelectorAll('[data-tutup]'), function (b) {
      b.addEventListener('click', function () { dlg.close(); });
    });
    dlg.addEventListener('click', function (ev) {
      var r = dlg.getBoundingClientRect();
      if (ev.clientX < r.left || ev.clientX > r.right || ev.clientY < r.top || ev.clientY > r.bottom) { dlg.close(); }
    });
    dlg.addEventListener('close', henti);
  }

  /* ============================================================
   * 3b. LOKASI SAYA (GPS) untuk filter terdekat / terjauh
   * Koordinat dibulatkan (3 desimal, sekitar 100 m), dikirim lewat alamat, dan tidak disimpan di server.
   * ============================================================ */
  var formSaring = doc.querySelector('[data-form-saring]');
  if (formSaring) {
    var tbGps  = formSaring.querySelector('[data-gps]');
    var inLat  = formSaring.querySelector('[data-lat]');
    var inLng  = formSaring.querySelector('[data-lng]');
    var infoG  = formSaring.querySelector('[data-gps-info]');
    var selUrut = formSaring.querySelector('[data-urut]');
    var tbHapus = formSaring.querySelector('[data-hapus-lokasi]');

    function infoGps(teks) { if (infoG) { infoG.textContent = teks; } }

    if (tbGps) {
      if (!('geolocation' in navigator)) {
        tbGps.disabled = true;
        infoGps('Browser ini tidak mendukung lokasi, jadi urutan terdekat dan terjauh tidak bisa dipakai.');
      } else {
        tbGps.addEventListener('click', function () {
          infoGps('Mencari lokasi Anda... Jika browser meminta izin, pilih Izinkan.');
          tbGps.disabled = true;
          navigator.geolocation.getCurrentPosition(function (pos) {
            inLat.value = pos.coords.latitude.toFixed(3);
            inLng.value = pos.coords.longitude.toFixed(3);
            if (selUrut && selUrut.value === 'nama') { selUrut.value = 'terdekat'; }
            infoGps('Lokasi ditemukan. Menampilkan daftar...');
            formSaring.submit();
          }, function (err) {
            tbGps.disabled = false;
            var pesan = {
              1: 'Izin lokasi ditolak. Aktifkan izin lokasi untuk situs ini di pengaturan browser, lalu coba lagi.',
              2: 'Lokasi tidak bisa ditentukan. Pastikan GPS atau layanan lokasi di perangkat menyala.',
              3: 'Mencari lokasi terlalu lama. Coba lagi.'
            };
            infoGps(pesan[err.code] || 'Lokasi tidak bisa diambil. Coba lagi.');
          }, { enableHighAccuracy: false, timeout: 12000, maximumAge: 60000 });
        });
      }
    }
    if (tbHapus) {
      tbHapus.addEventListener('click', function () {
        inLat.value = ''; inLng.value = '';
        if (selUrut && selUrut.value !== 'nama') { selUrut.value = 'nama'; }
        formSaring.submit();
      });
    }
  }

  /* ============================================================
   * 4. MENU DI LAYAR KECIL
   * ============================================================ */
  var tombolMenu = doc.querySelector('.tombol-menu');
  var menu = doc.getElementById('menu-utama');
  if (tombolMenu && menu) {
    tombolMenu.addEventListener('click', function () {
      var buka = menu.classList.toggle('buka');
      tombolMenu.setAttribute('aria-expanded', buka ? 'true' : 'false');
    });
  }

  /* ============================================================
   * 5. KONFIRMASI SEBELUM MENGHAPUS
   * ============================================================ */
  Array.prototype.forEach.call(doc.querySelectorAll('form[data-konfirmasi]'), function (f) {
    f.addEventListener('submit', function (ev) {
      if (!window.confirm(f.getAttribute('data-konfirmasi'))) { ev.preventDefault(); }
    });
  });
})();
