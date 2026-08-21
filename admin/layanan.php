<?php
declare(strict_types=1);
$module = 'layanan';
require __DIR__ . '/head.php';

$kategoriLabel = ['administrasi' => 'Administrasi', 'kesehatan' => 'Kesehatan', 'keuangan' => 'Keuangan', 'pendidikan' => 'Pendidikan', 'sosial' => 'Sosial', 'lainnya' => 'Lainnya'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('error', 'Sesi tidak valid. Muat ulang halaman lalu coba lagi.');
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $list = content_collection('layanan');

        if ($action === 'toggle') {
            $id = (int) ($_POST['id'] ?? -1);
            foreach ($list as $i => $a) {
                if ((int) $a['id'] === $id) {
                    $list[$i]['status'] = ($a['status'] ?? '') === 'terbit' ? 'draft' : 'terbit';
                }
            }
            content_save('layanan', $list);
            flash('ok', 'Status layanan diperbarui.');
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? -1);
            $list = array_values(array_filter($list, static fn($a) => (int) $a['id'] !== $id));
            content_save('layanan', $list);
            flash('ok', 'Layanan dihapus.');
        }
    }
    header('Location: layanan.php');
    exit;
}

$rows = content_collection('layanan');
?>
<div class="page-toolbar">
  <div>
    <h1>Layanan Informasi</h1>
    <p style="color:#5d6b7a;font-size:13.5px"><?= count($rows) ?> layanan terdaftar</p>
  </div>
  <a href="layanan-form.php" class="btn btn--amber">+ Tambah Layanan</a>
</div>

<div class="card">
  <div class="table-wrap">
    <?php if (!$rows): ?>
      <div class="empty">Belum ada layanan. Klik "Tambah Layanan" untuk membuat yang pertama.</div>
    <?php else: ?>
      <table class="adm">
        <thead>
          <tr><th>#</th><th>Nama</th><th>Kategori</th><th>Durasi</th><th>Biaya</th><th>Status</th><th>Aksi</th></tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $i => $a): $id = (int) $a['id']; ?>
            <tr>
              <td class="id-num"><?= $i + 1 ?></td>
              <td><b><?= e((string) $a['nama']) ?></b></td>
              <td><?= e($kategoriLabel[$a['kategori'] ?? ''] ?? (string) ($a['kategori'] ?? '')) ?></td>
              <td><?= e((string) $a['durasi']) ?></td>
              <td><?= e((string) $a['biaya']) ?></td>
              <td><span class="status-pill status-pill--<?= ($a['status'] ?? '') === 'terbit' ? 'terbit' : 'draft' ?>"><?= ($a['status'] ?? '') === 'terbit' ? 'Terbit' : 'Draft' ?></span></td>
              <td>
                <a class="btn btn--sm btn--line" href="layanan-form.php?id=<?= $id ?>">Edit</a>
                <form method="post" action="layanan.php" class="form-inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle">
                  <input type="hidden" name="id" value="<?= $id ?>">
                  <button type="submit" class="btn btn--sm btn--line"><?= ($a['status'] ?? '') === 'terbit' ? 'Arsipkan' : 'Terbitkan' ?></button>
                </form>
                <form method="post" action="layanan.php" class="form-inline" onsubmit="return confirm('Hapus layanan ini?')">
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
