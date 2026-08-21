<?php
declare(strict_types=1);
$module = 'berita';
require __DIR__ . '/head.php';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$list = content_collection('berita');
$edit = null;
foreach ($list as $b) { if ((int) $b['id'] === $id) { $edit = $b; break; } }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    if (!verify_csrf()) {
        flash('error', 'Sesi tidak valid. Muat ulang halaman lalu coba lagi.');
    } else {
        $judul = trim((string) ($_POST['judul'] ?? ''));
        $kategori = trim((string) ($_POST['kategori'] ?? ''));
        $tanggal = trim((string) ($_POST['tanggal'] ?? ''));
        $penulis = trim((string) ($_POST['penulis'] ?? ''));
        $ringkas = trim((string) ($_POST['ringkas'] ?? ''));
        $isi = trim((string) ($_POST['isi'] ?? ''));
        $status = (string) ($_POST['status'] ?? '') === 'terbit' ? 'terbit' : 'draft';
        $gambarUrl = trim((string) ($_POST['gambar_url'] ?? ''));

        if (mb_strlen($judul) < 5) $errors['judul'] = 'Judul minimal 5 karakter.';
        if ($kategori === '') $errors['kategori'] = 'Kategori wajib diisi.';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) $errors['tanggal'] = 'Tanggal tidak valid.';
        if ($penulis === '') $penulis = 'Humas Desa Jongkat';
        if (mb_strlen($ringkas) < 10) $errors['ringkas'] = 'Ringkasan minimal 10 karakter.';
        if (mb_strlen($isi) < 20) $errors['isi'] = 'Isi berita minimal 20 karakter.';

        if (!$errors) {
            if ($id > 0) {
                foreach ($list as $i => $b) {
                    if ((int) $b['id'] === $id) {
                        $oldGambar = (string) ($b['gambar'] ?? '');
                        $newGambar = handle_image_upload('gambar');
                        if ($newGambar) content_delete_img($oldGambar);
                        elseif ($gambarUrl !== '' && is_valid_url($gambarUrl)) $newGambar = $gambarUrl;
                        else $newGambar = $oldGambar;

                        $list[$i] = [
                            'id' => $id,
                            'judul' => $judul,
                            'kategori' => $kategori,
                            'tanggal' => $tanggal,
                            'penulis' => $penulis,
                            'ringkas' => $ringkas,
                            'isi' => $isi,
                            'gambar' => $newGambar,
                            'status' => $status,
                            'dibuat' => (string) ($b['dibuat'] ?? date('c')),
                            'diubah' => date('c'),
                        ];
                    }
                }
                content_save('berita', $list);
                flash('ok', 'Berita diperbarui.');
            } else {
                $newGambar = handle_image_upload('gambar');
                if (!$newGambar && $gambarUrl !== '' && is_valid_url($gambarUrl)) $newGambar = $gambarUrl;
                $list[] = [
                    'id' => content_next_id($list),
                    'judul' => $judul,
                    'kategori' => $kategori,
                    'tanggal' => $tanggal,
                    'penulis' => $penulis,
                    'ringkas' => $ringkas,
                    'isi' => $isi,
                    'gambar' => $newGambar ?? '',
                    'status' => $status,
                    'dibuat' => date('c'),
                ];
                content_save('berita', $list);
                flash('ok', 'Berita ditambahkan.');
            }
            header('Location: berita.php');
            exit;
        }
        $edit = [
            'id' => $id,
            'judul' => $judul,
            'kategori' => $kategori,
            'tanggal' => $tanggal,
            'penulis' => $penulis,
            'ringkas' => $ringkas,
            'isi' => $isi,
            'gambar' => $gambarUrl,
            'status' => $status,
        ];
    }
}

$v = $edit ?? ['id' => 0, 'judul' => '', 'kategori' => 'Kegiatan', 'tanggal' => date('Y-m-d'), 'penulis' => 'Humas Desa Jongkat', 'ringkas' => '', 'isi' => '', 'gambar' => '', 'status' => 'terbit'];
$catSuggest = ['Kegiatan', 'Pembangunan', 'Pelayanan', 'Pemberdayaan', 'Kesehatan', 'Pengumuman', 'Sosialisasi', 'Informasi'];
?>
<div class="page-toolbar">
  <h1><?= $id > 0 ? 'Edit Berita' : 'Tambah Berita' ?></h1>
  <a href="berita.php" class="btn btn--line">&larr; Kembali</a>
</div>

<div class="card" style="max-width:900px">
  <form method="post" action="berita-form.php" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
    <div class="modal__body">
      <?php if ($errors): ?>
        <div class="alert alert--error">Periksa kembali isian: <?= e(implode(' ', array_values($errors))) ?></div>
      <?php endif; ?>

      <div class="form-group">
        <label for="judul">Judul Berita *</label>
        <input type="text" id="judul" name="judul" required value="<?= e((string) $v['judul']) ?>">
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="kategori">Kategori</label>
          <input type="text" id="kategori" name="kategori" list="catList" value="<?= e((string) $v['kategori']) ?>">
          <datalist id="catList">
            <?php foreach ($catSuggest as $c): ?><option value="<?= e($c) ?>"></option><?php endforeach; ?>
          </datalist>
        </div>
        <div class="form-group">
          <label for="tanggal">Tanggal</label>
          <input type="date" id="tanggal" name="tanggal" required value="<?= e((string) $v['tanggal']) ?>">
        </div>
        <div class="form-group">
          <label for="penulis">Penulis</label>
          <input type="text" id="penulis" name="penulis" value="<?= e((string) $v['penulis']) ?>">
        </div>
        <div class="form-group">
          <label for="status">Status</label>
          <select id="status" name="status">
            <option value="terbit" <?= $v['status'] === 'terbit' ? 'selected' : '' ?>>Terbit</option>
            <option value="draft" <?= $v['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label for="ringkas">Ringkasan (tampil di kartu berita) *</label>
        <textarea id="ringkas" name="ringkas" rows="2" required><?= e((string) $v['ringkas']) ?></textarea>
      </div>

      <div class="form-group">
        <label for="isi">Isi Berita (HTML) *</label>
        <textarea id="isi" name="isi" rows="10" required style="min-height:220px"><?= e((string) $v['isi']) ?></textarea>
        <p class="form-hint">Bisa memakai tag HTML: &lt;p&gt;, &lt;h3&gt;, &lt;ul&gt;, &lt;li&gt;, &lt;blockquote&gt;.</p>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="gambar">Upload Gambar (opsional, maks. 2 MB)</label>
          <input type="file" id="gambar" name="gambar" accept="image/*">
          <p class="form-hint">Format JPG/PNG/WebP/GIF. Jika diisi, mengunggah akan mengganti gambar lama.</p>
        </div>
        <div class="form-group">
          <label for="gambar_url">Atau URL Gambar (opsional)</label>
          <input type="url" id="gambar_url" name="gambar_url" value="<?= preg_match('#^https?://#', (string) $v['gambar']) ? e((string) $v['gambar']) : '' ?>" placeholder="https://...">
        </div>
      </div>

      <?php $g = (string) $v['gambar']; if ($g && preg_match('#^https?://#', $g)): ?>
        <img class="thumb" src="<?= e($g) ?>" alt="Preview">
      <?php elseif ($g): ?>
        <img class="thumb" src="../<?= e($g) ?>" alt="Preview">
      <?php endif; ?>
    </div>
    <div class="modal__foot">
      <a href="berita.php" class="btn btn--line">Batal</a>
      <button type="submit" class="btn btn--amber">Simpan Berita</button>
    </div>
  </form>
</div>
</div>
</body>
</html>
