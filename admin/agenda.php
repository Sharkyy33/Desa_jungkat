<?php
declare(strict_types=1);
$module = 'agenda';
require __DIR__ . '/head.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('error', 'Sesi tidak valid. Muat ulang halaman lalu coba lagi.');
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $list = content_collection('agenda');

        if ($action === 'toggle') {
            $id = (int) ($_POST['id'] ?? -1);
            foreach ($list as $i => $a) {
                if ((int) $a['id'] === $id) {
                    $list[$i]['status'] = ($a['status'] ?? '') === 'terbit' ? 'draft' : 'terbit';
                }
            }
            content_save('agenda', $list);
            flash('ok', 'Status agenda diperbarui.');
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? -1);
            $list = array_values(array_filter($list, static fn($a) => (int) $a['id'] !== $id));
            content_save('agenda', $list);
            flash('ok', 'Agenda dihapus.');
        }
    }
    header('Location: agenda.php');
    exit;
}

$rows = content_collection('agenda');
usort($rows, static fn($a, $b) => (string) ($a['tanggal'] ?? '') <=> (string) ($b['tanggal'] ?? ''));
?>
<div class="page-toolbar">
  <div>
    <h1>Agenda &amp; Kalender Kegiatan</h1>
    <p style="color:#5d6b7a;font-size:13.5px"><?= count($rows) ?> agenda terdaftar</p>
  </div>
  <a href="agenda-form.php" class="btn btn--amber">+ Tambah Agenda</a>
</div>

<div class="card">
  <div class="table-wrap">
    <?php if (!$rows): ?>
      <div class="empty">Belum ada agenda. Klik "Tambah Agenda" untuk membuat yang pertama.</div>
    <?php else: ?>
      <table class="adm">
        <thead>
          <tr><th>#</th><th>Judul</th><th>Tanggal</th><th>Jam</th><th>Tempat</th><th>Status</th><th>Aksi</th></tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $i => $a): $id = (int) $a['id']; ?>
            <tr>
              <td class="id-num"><?= $i + 1 ?></td>
              <td><b><?= e((string) $a['judul']) ?></b></td>
              <td><?= e((string) $a['tanggal']) ?></td>
              <td><?= e((string) $a['jam']) ?></td>
              <td><?= e((string) $a['tempat']) ?></td>
              <td><span class="status-pill status-pill--<?= ($a['status'] ?? '') === 'terbit' ? 'terbit' : 'draft' ?>"><?= ($a['status'] ?? '') === 'terbit' ? 'Terbit' : 'Draft' ?></span></td>
              <td>
                <a class="btn btn--sm btn--line" href="agenda-form.php?id=<?= $id ?>">Edit</a>
                <form method="post" action="agenda.php" class="form-inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle">
                  <input type="hidden" name="id" value="<?= $id ?>">
                  <button type="submit" class="btn btn--sm btn--line"><?= ($a['status'] ?? '') === 'terbit' ? 'Arsipkan' : 'Terbitkan' ?></button>
                </form>
                <form method="post" action="agenda.php" class="form-inline" onsubmit="return confirm('Hapus agenda ini?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= $id ?>">
                  <button type="submit" class="btn btn--sm btn--danger">Hapus</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>
</div>
</body>
</html>
