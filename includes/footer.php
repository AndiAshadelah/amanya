</div><!-- /.bungkus.halaman -->
</main>

<footer class="kaki">
  <div class="bungkus">
    <div class="kaki-atas">
      <a class="logo" href="<?= e(url($areaAdmin ? 'admin/index.php' : 'index.php')) ?>" aria-label="<?= e(NAMA_SITUS) ?>, ke halaman awal">
        <?= logo_situs() ?><span>Aman<b>Ya</b></span>
      </a>
      <nav aria-label="Menu footer">
        <ul class="kaki-menu">
          <?php foreach ($daftarMenu as [$href, $label]): ?>
            <li><a href="<?= e(url($href)) ?>"><?= e($label) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </nav>
      <p class="kaki-lokasi" data-tanpa-suara><?= ikon('i-tempat') ?><span>Makassar</span></p>
    </div>
    <div class="kaki-bawah">
      <p data-tanpa-suara>&copy; <?= date('Y') ?> <?= e(NAMA_SITUS) ?></p>
      <p>Informasi tempat ramah disabilitas di Indonesia.</p>
    </div>
  </div>
</footer>

<div id="bar-suara" class="bar-suara" hidden>
  <p id="info-suara" role="status"></p>
  <button type="button" id="henti-suara" class="tombol kecil"><?= ikon('i-henti') ?>Hentikan suara</button>
</div>
</body>
</html>
