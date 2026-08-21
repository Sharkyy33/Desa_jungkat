<?php
declare(strict_types=1);
$module = 'pengaturan';
require __DIR__ . '/head.php';

function sval(string $key, string $default = ''): string {
    global $s;
    $parts = explode('.', $key);
    $node = $s;
    foreach ($parts as $p) {
        if (!is_array($node) || !isset($node[$p])) return $default;
        $node = $node[$p];
    }
    return is_scalar($node) ? (string) $node : $default;
}

function clean_text(string $v): string {
    return trim(strip_tags($v));
}
function clean_html(string $v): string {
    return trim(strip_tags($v, '<br>'));
}
function clean_url(string $v): string {
    $v = trim($v);
    if ($v === '') return '';
    if (preg_match('#^https?://#', $v)) return $v;
    return '';
}

$s = read_settings();
if ($s === []) $s = default_settings();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('error', 'Sesi tidak valid. Muat ulang halaman lalu coba lagi.');
    } else {
        $id = (array) ($_POST['identitas'] ?? []);
        $st = (array) ($_POST['statistik'] ?? []);
        $he = (array) ($_POST['hero'] ?? []);
        $so = (array) ($_POST['sosmed'] ?? []);
        $et = (array) ($_POST['etalase'] ?? []);

        $nama = clean_text((string) ($id['nama_desa'] ?? ''));
        $alamat = clean_text((string) ($id['alamat'] ?? ''));
        $email = clean_text((string) ($id['email'] ?? ''));

        if ($nama === '') $errors[] = 'Nama desa wajib diisi.';
        if ($alamat === '') $errors[] = 'Alamat wajib diisi.';
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email tidak valid.';

        if (!$errors) {
            $identitas = [
                'nama_desa' => $nama,
                'kabupaten' => clean_text((string) ($id['kabupaten'] ?? '')),
                'alamat' => $alamat,
                'telepon' => clean_text((string) ($id['telepon'] ?? '')),
                'whatsapp' => clean_text((string) ($id['whatsapp'] ?? '')),
                'email' => $email,
                'cuaca' => clean_text((string) ($id['cuaca'] ?? '')),
                'jam_layanan' => clean_html((string) ($id['jam_layanan'] ?? '')),
                'footer_tentang' => clean_text((string) ($id['footer_tentang'] ?? '')),
                'copyright' => clean_html((string) ($id['copyright'] ?? '')),
            ];

            $statistik = [];
            foreach (array_slice($st, 0, 4) as $row) {
                $nilai = clean_text((string) ($row['nilai'] ?? ''));
                if ($nilai !== '') $statistik[] = ['nilai' => $nilai];
            }
            if (!$statistik) $statistik = default_settings()['statistik'];

            $hero = [];
            foreach (array_slice($he, 0, 3) as $row) {
                $hero[] = [
                    'tag' => clean_text((string) ($row['tag'] ?? '')),
                    'judul' => clean_text((string) ($row['judul'] ?? '')),
                    'deskripsi' => clean_text((string) ($row['deskripsi'] ?? '')),
                    'btn_teks' => clean_text((string) ($row['btn_teks'] ?? '')),
                    'btn_link' => clean_text((string) ($row['btn_link'] ?? '')),
                    'gambar' => clean_url((string) ($row['gambar'] ?? '')),
                ];
            }

            $sosmed = [];
            foreach (array_slice($so, 0, 6) as $row) {
                $nm = clean_text((string) ($row['nama'] ?? ''));
                $ur = clean_text((string) ($row['url'] ?? ''));
                if ($nm === '' && $ur === '') continue;
                $sosmed[] = ['nama' => $nm, 'url' => $ur];
            }
            if (!$sosmed) $sosmed = default_settings()['sosmed'];

            $etalase = [];
            foreach (array_slice($et, 0, 12) as $row) {
                $judul = clean_text((string) ($row['judul'] ?? ''));
                $link = clean_text((string) ($row['link'] ?? ''));
                $gambar = clean_url((string) ($row['gambar'] ?? ''));
                if ($judul === '' && $link === '' && $gambar === '') continue;
                $etalase[] = ['judul' => $judul, 'link' => $link, 'gambar' => $gambar];
            }

            $new = [
                'identitas' => $identitas,
                'statistik' => $statistik,
                'hero' => $hero,
                'sosmed' => $sosmed,
                'etalase' => $etalase,
            ];

            if (write_settings($new)) {
                $s = $new;
                flash('ok', 'Pengaturan situs berhasil disimpan.');
            } else {
                flash('error', 'Gagal menyimpan pengaturan. Periksa izin tulis folder data/.');
            }
        } else {
            flash('error', implode(' ', $errors));
        }
    }
    header('Location: pengaturan.php');
    exit;
}

$sosmed = $s['sosmed'] ?? default_settings()['sosmed'];
$etalase = $s['etalase'] ?? default_settings()['etalase'];
$etCount = count($etalase);
?>
<div class="page-toolbar">
  <h1>Pengaturan Umum Situs</h1>
  <p style="color:#5d6b7a;font-size:13.5px">Atur identitas, kontak, statistik, hero slider, media sosial, dan quick links.</p>
</div>

<form method="post" action="pengaturan.php">
  <?= csrf_field() ?>

  <div class="card">
    <div class="card__head"><h2>Identitas &amp; Kontak</h2></div>
    <div class="modal__body">
      <div class="form-grid">
        <div class="form-group">
          <label for="id-nama">Nama Desa *</label>
          <input type="text" id="id-nama" name="identitas[nama_desa]" value="<?= e(sval('identitas.nama_desa')) ?>">
        </div>
        <div class="form-group">
          <label for="id-kab">Kabupaten</label>
          <input type="text" id="id-kab" name="identitas[kabupaten]" value="<?= e(sval('identitas.kabupaten')) ?>">
        </div>
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label for="id-alamat">Alamat *</label>
          <input type="text" id="id-alamat" name="identitas[alamat]" value="<?= e(sval('identitas.alamat')) ?>">
        </div>
        <div class="form-group">
          <label for="id-telp">Telepon</label>
          <input type="text" id="id-telp" name="identitas[telepon]" value="<?= e(sval('identitas.telepon')) ?>">
        </div>
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label for="id-wa">WhatsApp (angka saja, mis. 62812xxxx)</label>
          <input type="text" id="id-wa" name="identitas[whatsapp]" value="<?= e(sval('identitas.whatsapp')) ?>">
        </div>
        <div class="form-group">
          <label for="id-email">Email</label>
          <input type="email" id="id-email" name="identitas[email]" value="<?= e(sval('identitas.email')) ?>">
        </div>
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label for="id-cuaca">Teks Cuaca (top bar)</label>
          <input type="text" id="id-cuaca" name="identitas[cuaca]" value="<?= e(sval('identitas.cuaca')) ?>">
        </div>
        <div class="form-group">
          <label for="id-jam">Jam Layanan (boleh pakai &lt;br&gt;)</label>
          <input type="text" id="id-jam" name="identitas[jam_layanan]" value="<?= e(sval('identitas.jam_layanan')) ?>">
        </div>
      </div>
      <div class="form-group">
        <label for="id-tentang">Teks Tentang (footer)</label>
        <textarea id="id-tentang" name="identitas[footer_tentang]" rows="2"><?= e(sval('identitas.footer_tentang')) ?></textarea>
      </div>
      <div class="form-group">
        <label for="id-cr">Copyright (footer)</label>
        <input type="text" id="id-cr" name="identitas[copyright]" value="<?= e(sval('identitas.copyright')) ?>">
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card__head"><h2>Statistik Utama (Beranda)</h2></div>
    <div class="modal__body">
      <div class="form-grid">
        <?php $stl = [0 => 'Jumlah Penduduk', 1 => 'Kepala Keluarga', 2 => 'Dusun / RT', 3 => 'Akses Layanan']; ?>
        <?php foreach ($s['statistik'] ?? default_settings()['statistik'] as $i => $row): if ($i >= 4) break; ?>
          <div class="form-group">
            <label><?= e($stl[$i]) ?></label>
            <input type="text" name="statistik[<?= $i ?>][nilai]" value="<?= e((string) ($row['nilai'] ?? '')) ?>">
          </div>
        <?php endforeach; ?>
        <?php for ($i = count($s['statistik'] ?? []); $i < 4; $i++): ?>
          <div class="form-group">
            <label><?= e($stl[$i]) ?></label>
            <input type="text" name="statistik[<?= $i ?>][nilai]" value="">
          </div>
        <?php endfor; ?>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card__head"><h2>Hero Slider</h2></div>
    <div class="modal__body">
      <?php $hero = $s['hero'] ?? default_settings()['hero']; for ($i = 0; $i < 3; $i++): $h = $hero[$i] ?? []; ?>
        <div class="hero-block">
          <h3 class="hero-block__title">Slide <?= $i + 1 ?></h3>
          <div class="form-grid">
            <div class="form-group">
              <label>Tag</label>
              <input type="text" name="hero[<?= $i ?>][tag]" value="<?= e((string) ($h['tag'] ?? '')) ?>">
            </div>
            <div class="form-group">
              <label>Judul *</label>
              <input type="text" name="hero[<?= $i ?>][judul]" value="<?= e((string) ($h['judul'] ?? '')) ?>">
            </div>
          </div>
          <div class="form-group">
            <label>Deskripsi</label>
            <textarea name="hero[<?= $i ?>][deskripsi]" rows="2"><?= e((string) ($h['deskripsi'] ?? '')) ?></textarea>
          </div>
          <div class="form-grid">
            <div class="form-group">
              <label>Teks Tombol</label>
              <input type="text" name="hero[<?= $i ?>][btn_teks]" value="<?= e((string) ($h['btn_teks'] ?? '')) ?>">
            </div>
            <div class="form-group">
              <label>Link Tombol</label>
              <input type="text" name="hero[<?= $i ?>][btn_link]" value="<?= e((string) ($h['btn_link'] ?? '')) ?>" placeholder="berita.html">
            </div>
          </div>
          <div class="form-group">
            <label>URL Gambar</label>
            <input type="url" name="hero[<?= $i ?>][gambar]" value="<?= e((string) ($h['gambar'] ?? '')) ?>" placeholder="https://...">
            <?php $g = (string) ($h['gambar'] ?? ''); if ($g !== ''): ?>
              <img class="thumb" src="<?= e($g) ?>" alt="Preview slide">
            <?php endif; ?>
          </div>
        </div>
      <?php endfor; ?>
    </div>
  </div>

  <div class="card">
    <div class="card__head"><h2>Media Sosial</h2></div>
    <div class="modal__body">
      <?php for ($i = 0; $i < 4; $i++): $m = $sosmed[$i] ?? []; ?>
        <div class="form-grid" style="align-items:end">
          <div class="form-group">
            <label>Nama</label>
            <input type="text" name="sosmed[<?= $i ?>][nama]" value="<?= e((string) ($m['nama'] ?? '')) ?>">
          </div>
          <div class="form-group">
            <label>URL</label>
            <input type="text" name="sosmed[<?= $i ?>][url]" value="<?= e((string) ($m['url'] ?? '')) ?>" placeholder="https://...">
          </div>
        </div>
      <?php endfor; ?>
      <p class="form-hint">URL dengan nama yang cocok akan diterapkan pada menu "Media Sosial" (navigasi) dan ikon sosial (footer). Kosongkan nama+URL untuk menyembunyikan.</p>
    </div>
  </div>

  <div class="card">
    <div class="card__head">
      <h2>Quick Links / Etalase</h2>
      <button type="button" class="btn btn--sm btn--line" id="addEtalase">+ Tambah Kartu</button>
    </div>
    <div class="modal__body" id="etalaseWrap">
      <?php foreach ($etalase as $i => $e): ?>
        <div class="et-row">
          <div class="form-grid" style="align-items:end">
            <div class="form-group">
              <label>Judul</label>
              <input type="text" name="etalase[<?= $i ?>][judul]" value="<?= e((string) ($e['judul'] ?? '')) ?>">
            </div>
            <div class="form-group">
              <label>Link</label>
              <input type="text" name="etalase[<?= $i ?>][link]" value="<?= e((string) ($e['link'] ?? '')) ?>">
            </div>
            <div class="form-group">
              <label>URL Gambar</label>
              <input type="text" name="etalase[<?= $i ?>][gambar]" value="<?= e((string) ($e['gambar'] ?? '')) ?>">
            </div>
            <button type="button" class="btn btn--sm btn--danger et-del">Hapus</button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="admin-foot">
    <a href="dashboard.php" class="btn btn--line">Batal</a>
    <button type="submit" class="btn btn--amber">Simpan Pengaturan</button>
  </div>
</form>

<template id="etalaseTpl">
  <div class="et-row">
    <div class="form-grid" style="align-items:end">
      <div class="form-group">
        <label>Judul</label>
        <input type="text" name="etalase[IDX][judul]" value="">
      </div>
      <div class="form-group">
        <label>Link</label>
        <input type="text" name="etalase[IDX][link]" value="">
      </div>
      <div class="form-group">
        <label>URL Gambar</label>
        <input type="text" name="etalase[IDX][gambar]" value="">
      </div>
      <button type="button" class="btn btn--sm btn--danger et-del">Hapus</button>
    </div>
  </div>
</template>

<script>
(function () {
  var wrap = document.getElementById('etalaseWrap');
  var tpl = document.getElementById('etalaseTpl');
  var idx = <?= $etCount ?>;
  function nextIndex() {
    var max = idx;
    wrap.querySelectorAll('input[name^="etalase["]').forEach(function (inp) {
      var m = inp.name.match(/etalase\[(\d+)\]/);
      if (m) max = Math.max(max, parseInt(m[1], 10) + 1);
    });
    idx = max;
    return idx;
  }
  document.getElementById('addEtalase').addEventListener('click', function () {
    var n = nextIndex();
    var frag = document.importNode(tpl.content, true);
    frag.querySelectorAll('input').forEach(function (inp) {
      inp.name = inp.name.replace('IDX', n);
    });
    var div = frag.querySelector('.et-row');
    div.querySelector('.et-del').addEventListener('click', function () { div.remove(); });
    wrap.appendChild(div);
  });
  wrap.addEventListener('click', function (e) {
    if (e.target.classList.contains('et-del')) {
      e.target.closest('.et-row').remove();
    }
  });
})();
</script>
</div>
</body>
</html>
