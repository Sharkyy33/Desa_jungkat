<?php
declare(strict_types=1);
$module = 'layanan';
require __DIR__ . '/head.php';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$list = content_collection('layanan');
$edit = null;
foreach ($list as $a) { if ((int) $a['id'] === $id) { $edit = $a; break; } }

$kategoriLabel = ['administrasi' => 'Administrasi', 'kesehatan' => 'Kesehatan', 'keuangan' => 'Keuangan', 'pendidikan' => 'Pendidikan', 'sosial' => 'Sosial', 'lainnya' => 'Lainnya'];

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    if (!verify_csrf()) {
        flash('error', 'Sesi tidak valid. Muat ulang halaman lalu coba lagi.');
    } else {
        $nama = trim((string) ($_POST['nama'] ?? ''));
        $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));
        $kategori = trim((string) ($_POST['kategori'] ?? ''));
        $durasi = trim((string) ($_POST['durasi'] ?? ''));
        $biaya = trim((string) ($_POST['biaya'] ?? ''));
        $url = trim((string) ($_POST['url'] ?? ''));
        $status = (string) ($_POST['status'] ?? '') === 'terbit' ? 'terbit' : 'draft';

        if (mb_strlen($nama) < 3) $errors['nama'] = 'Nama layanan minimal 3 karakter.';
        if (mb_strlen($deskripsi) < 10) $errors['deskripsi'] = 'Deskripsi minimal 10 karakter.';
        if (!isset($kategoriLabel[$kategori])) $errors['kategori'] = 'Kategori tidak valid.';
        if ($url !== '' && !is_valid_url($url)) $errors['url'] = 'URL tidak valid.';

        if (!$errors) {
            if ($id > 0) {
                foreach ($list as $i => $a) {
                    if ((int) $a['id'] === $id) {
                        $list[$i] = [
                            'id' => $id,
                            'nama' => $nama,
                            'deskripsi' => $deskripsi,
                            'kategori' => $kategori,
                            'durasi' => $durasi,
                            'biaya' => $biaya,
                            'url' => $url,
                            'status' => $status,
                            'dibuat' => (string) ($a['dibuat'] ?? date('c')),
                            'diubah' => date('c'),
                        ];
                    }
                }
                content_save('layanan', $list);
                flash('ok', 'Layanan diperbarui.');
            } else {
                $list[] = [
                    'id' => content_next_id($list),
                    'nama' => $nama,
                    'deskripsi' => $deskripsi,
                    'kategori' => $kategori,
                    'durasi' => $durasi,
                    'biaya' => $biaya,
                    'url' => $url,
                    'status' => $status,
                    'dibuat' => date('c'),
                ];
                content_save('layanan', $list);
                flash('ok', 'Layanan ditambahkan.');
            }
            header('Location: layanan.php');
            exit;
        }
        $edit = ['id' => $id, 'nama' => $nama, 'deskripsi' => $deskripsi, 'kategori' => $kategori, 'durasi' => $durasi, 'biaya' => $biaya, 'url' => $url, 'status' => $status];
    }
}

$v = $edit ?? ['id' => 0, 'nama' => '', 'deskripsi' => '', 'kategori' => 'administrasi', 'durasi' => '1 hari kerja', 'biaya' => 'Gratis', 'url' => '', 'status' => 'terbit'];
?>
<div class="page-toolbar">
  <h1><?= $id > 0 ? 'Edit Layanan' : 'Tambah Layanan' ?></h1>
  <a href="layanan.php" class="btn btn--line">&larr; Kembali</a>
</div>

<div class="card" style="max-width:640px">
  <form method="post" action="layanan-form.php">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
    <div class="modal__body">
      <?php if ($errors): ?>
        <div class="alert alert--error"><?= e(implode(' ', array_values($errors))) ?></div>
      <?php endif; ?>

      <div class="form-group">
        <label for="nama">Nama Layanan *</label>
        <input type="text" id="nama" name="nama" required value="<?= e((string) $v['nama']) ?>">
      </div>

      <div class="form-group">
        <label for="deskripsi">Deskripsi *</label>
        <textarea id="deskripsi" name="deskripsi" rows="3" required><?= e((string) $v['deskripsi']) ?></textarea>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="kategori">Kategori</label>
          <select id="kategori" name="kategori">
            <?php foreach ($kategoriLabel as $val => $label): ?>
              <option value="<?= e($val) ?>" <?= ($v['kategori'] ?? '') === $val ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="durasi">Durasi Penyelesaian</label>
          <input type="text" id="durasi" name="durasi" value="<?= e((string) $v['durasi']) ?>" placeholder="3 hari kerja">
        </div>
        <div class="form-group">
          <label for="biaya">Biaya</label>
          <input type="text" id="biaya" name="biaya" value="<?= e((string) $v['biaya']) ?>" placeholder="Gratis">
        </div>
        <div class="form-group">
          <label for="url">URL (opsional)</label>
          <input type="url" id="url" name="url" value="<?= e((string) $v['url']) ?>" placeholder="https://...">
        </div>
      </div>

      <div class="form-group">
        <label for="status">Status</label>
        <select id="status" name="status">
          <option value="terbit" <?= $v['status'] === 'terbit' ? 'selected' : '' ?>>Terbit</option>
          <option value="draft" <?= $v['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
        </select>
      </div>
    </div>
    <div class="modal__foot">
      <a href="layanan.php" class="btn btn--line">Batal</a>
      <button type="submit" class="btn btn--amber">Simpan Layanan</button>
    </div>
  </form>
</div>
</div>
</body>
</html>
