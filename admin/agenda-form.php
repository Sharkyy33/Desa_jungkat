<?php
declare(strict_types=1);
$module = 'agenda';
require __DIR__ . '/head.php';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$list = content_collection('agenda');
$edit = null;
foreach ($list as $a) { if ((int) $a['id'] === $id) { $edit = $a; break; } }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    if (!verify_csrf()) {
        flash('error', 'Sesi tidak valid. Muat ulang halaman lalu coba lagi.');
    } else {
        $judul = trim((string) ($_POST['judul'] ?? ''));
        $tanggal = trim((string) ($_POST['tanggal'] ?? ''));
        $jam = trim((string) ($_POST['jam'] ?? ''));
        $tempat = trim((string) ($_POST['tempat'] ?? ''));
        $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));
        $status = (string) ($_POST['status'] ?? '') === 'terbit' ? 'terbit' : 'draft';

        if (mb_strlen($judul) < 3) $errors['judul'] = 'Judul minimal 3 karakter.';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) $errors['tanggal'] = 'Tanggal tidak valid.';
        if ($tempat === '') $errors['tempat'] = 'Tempat wajib diisi.';
        if ($jam === '') $jam = '08.00 WIB';

        if (!$errors) {
            if ($id > 0) {
                foreach ($list as $i => $a) {
                    if ((int) $a['id'] === $id) {
                        $list[$i] = [
                            'id' => $id,
                            'judul' => $judul,
                            'tanggal' => $tanggal,
                            'jam' => $jam,
                            'tempat' => $tempat,
                            'deskripsi' => $deskripsi,
                            'status' => $status,
                            'dibuat' => (string) ($a['dibuat'] ?? date('c')),
                            'diubah' => date('c'),
                        ];
                    }
                }
                content_save('agenda', $list);
                flash('ok', 'Agenda diperbarui.');
            } else {
                $list[] = [
                    'id' => content_next_id($list),
                    'judul' => $judul,
                    'tanggal' => $tanggal,
                    'jam' => $jam,
                    'tempat' => $tempat,
                    'deskripsi' => $deskripsi,
                    'status' => $status,
                    'dibuat' => date('c'),
                ];
                content_save('agenda', $list);
                flash('ok', 'Agenda ditambahkan.');
            }
            header('Location: agenda.php');
            exit;
        }
        $edit = ['id' => $id, 'judul' => $judul, 'tanggal' => $tanggal, 'jam' => $jam, 'tempat' => $tempat, 'deskripsi' => $deskripsi, 'status' => $status];
    }
}

$v = $edit ?? ['id' => 0, 'judul' => '', 'tanggal' => date('Y-m-d'), 'jam' => '08.00 WIB', 'tempat' => '', 'deskripsi' => '', 'status' => 'terbit'];
?>
<div class="page-toolbar">
  <h1><?= $id > 0 ? 'Edit Agenda' : 'Tambah Agenda' ?></h1>
  <a href="agenda.php" class="btn btn--line">&larr; Kembali</a>
</div>

<div class="card" style="max-width:640px">
  <form method="post" action="agenda-form.php">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
    <div class="modal__body">
      <?php if ($errors): ?>
        <div class="alert alert--error"><?= e(implode(' ', array_values($errors))) ?></div>
      <?php endif; ?>

      <div class="form-group">
        <label for="judul">Judul Agenda *</label>
        <input type="text" id="judul" name="judul" required value="<?= e((string) $v['judul']) ?>">
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="tanggal">Tanggal *</label>
          <input type="date" id="tanggal" name="tanggal" required value="<?= e((string) $v['tanggal']) ?>">
        </div>
        <div class="form-group">
          <label for="jam">Jam</label>
          <input type="text" id="jam" name="jam" value="<?= e((string) $v['jam']) ?>" placeholder="09.00 WIB">
        </div>
      </div>

      <div class="form-group">
        <label for="tempat">Tempat *</label>
        <input type="text" id="tempat" name="tempat" required value="<?= e((string) $v['tempat']) ?>" placeholder="Balai Desa">
      </div>

      <div class="form-group">
        <label for="deskripsi">Deskripsi (opsional)</label>
        <textarea id="deskripsi" name="deskripsi" rows="3"><?= e((string) $v['deskripsi']) ?></textarea>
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
      <a href="agenda.php" class="btn btn--line">Batal</a>
      <button type="submit" class="btn btn--amber">Simpan Agenda</button>
    </div>
  </form>
</div>
</div>
</body>
</html>
