<?php
declare(strict_types=1);
$module = 'berita';
require __DIR__ . '/head.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('error', 'Sesi tidak valid. Muat ulang halaman lalu coba lagi.');
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $list = content_collection('berita');

        if ($action === 'toggle') {
            $id = (int) ($_POST['id'] ?? -1);
            foreach ($list as $i => $b) {
                if ((int) $b['id'] === $id) {
                    $list[$i]['status'] = ($b['status'] ?? '') === 'terbit' ? 'draft' : 'terbit';
                }
            }
            content_save('berita', $list);
            flash('ok', 'Status berita diperbarui.');
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? -1);
            foreach ($list as $b) {
                if ((int) $b['id'] === $id) content_delete_img((string) ($b['gambar'] ?? ''));
            }
            $list = array_values(array_filter($list, static fn($b) => (int) $b['id'] !== $id));
            content_save('berita', $list);
            flash('ok', 'Berita dihapus.');
        }
    }
    header('Location: berita.php');
    exit;
}

$rows = content_collection('berita');
usort($rows, static fn($a, $b) => ((string) ($b['tanggal'] ?? '') <=> (string) ($a['tanggal'] ?? '')) ?: ((int) ($b['id'] ?? 0) <=> (int) ($a['id'] ?? 0)));
?>
<div class="page-toolbar">
  <div>
    <h1>Berita &amp; Kegiatan</h1>
    <p style="color:#5d6b7a;font-size:13.5px"><?= count($rows) ?> berita terdaftar</p>
  </div>
  <a href="berita-form.php" class="btn btn--amber">+ Tambah Berita</a>
</div>

<div class="card">
  <div class="table-wrap">
    <?php if (!$rows): ?>
      <div class="empty">Belum ada berita. Klik "Tambah Berita" untuk membuat yang pertama.</div>
    <?php else: ?>
      <table class="adm">
        <thead>
          <tr><th>#</th><th>Judul</th><th>Kategori</th><th>Tanggal</th><th>Gambar</th><th>Status</th><th>Aksi</th></tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $i => $b): $id = (int) $b['id']; ?>
            <tr>
              <td class="id-num"><?= $i + 1 ?></td>
              <td><b><?= e(mb_strimwidth((string) $b['judul'], 0, 60, '...')) ?></b></td>
              <td><?= e((string) $b['kategori']) ?></td>
              <td><?= e((string) $b['tanggal']) ?></td>
              <td>
                <?php $g = (string) ($b['gambar'] ?? ''); if ($g): ?>
                  <a href="<?= e($g) ?>" target="_blank" rel="noopener">lihat</a>
                <?php else: ?>-<?php endif; ?>
              </td>
              <td><span class="status-pill status-pill--<?= ($b['status'] ?? '') === 'terbit' ? 'terbit' : 'draft' ?>"><?= ($b['status'] ?? '') === 'terbit' ? 'Terbit' : 'Draft' ?></span></td>
              <td>
                <a class="btn btn--sm btn--line" href="berita-form.php?id=<?= $id ?>">Edit</a>
                <form method="post" action="berita.php" class="form-inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle">
                  <input type="hidden" name="id" value="<?= $id ?>">
                  <button type="submit" class="btn btn--sm btn--line"><?= ($b['status'] ?? '') === 'terbit' ? 'Arsipkan' : 'Terbitkan' ?></button>
                </form>
                <form method="post" action="berita.php" class="form-inline" onsubmit="return confirm('Hapus berita ini?')">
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
