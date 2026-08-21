<?php
declare(strict_types=1);
$module = 'dashboard';
require __DIR__ . '/head.php';

function lampiran_path(string $name): ?string {
    $dir = rtrim((string) cfg('data_dir', __DIR__ . '/../data'), '/\\') . DIRECTORY_SEPARATOR . 'lampiran';
    $p = $dir . DIRECTORY_SEPARATOR . basename($name);
    return is_file($p) ? $p : null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('error', 'Sesi tidak valid. Muat ulang halaman lalu coba lagi.');
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $list = read_aduan();

        if ($action === 'status') {
            $id = (int) ($_POST['id'] ?? -1);
            $st = (string) ($_POST['status'] ?? '');
            if (in_array($st, ['baru', 'proses', 'selesai'], true)) {
                foreach ($list as $i => $a) {
                    if ((int) $a['id'] === $id) {
                        $list[$i]['status'] = $st;
                        $list[$i]['updated'] = date('c');
                    }
                }
                write_aduan($list);
                flash('ok', 'Status aduan diperbarui.');
            }
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? -1);
            foreach ($list as $a) {
                if ((int) $a['id'] === $id) {
                    foreach ($a['files'] ?? [] as $f) {
                        $p = lampiran_path((string) $f['saved']);
                        if ($p) @unlink($p);
                    }
                }
            }
            $list = array_values(array_filter($list, static fn($a) => (int) $a['id'] !== $id));
            write_aduan($list);
            flash('ok', 'Aduan berhasil dihapus.');
        }
    }
    header('Location: dashboard.php');
    exit;
}

$list = read_aduan();
$stats = ['total' => count($list), 'baru' => 0, 'proses' => 0, 'selesai' => 0];
foreach ($list as $a) {
    $s = (string) ($a['status'] ?? 'baru');
    if (isset($stats[$s])) $stats[$s]++;
}
$rows = array_reverse($list);

function fmt_date(string $iso): string {
    $t = strtotime($iso);
    return $t ? date('d M Y, H:i', $t) : $iso;
}
function lampiran_link(array $f): string {
    $p = lampiran_path((string) $f['saved']);
    if (!$p) return e((string) $f['name']) . ' <span style="color:#c64450">(file hilang)</span>';
    $href = '../data/lampiran/' . rawurlencode(basename($p));
    return '<a href="' . e($href) . '" target="_blank" rel="noopener">' . e((string) $f['name']) . ' (' . e((string) $f['size']) . ' KB)</a>';
}
?>
<div class="admin-head">
  <div>
    <h1>Dashboard Aduan Warga</h1>
    <p>Halo, <?= e(admin_username()) ?> &mdash; <?= date('l, d F Y') ?></p>
  </div>
</div>

<div class="stats">
  <div class="stat"><div class="stat__num"><?= $stats['total'] ?></div><div class="stat__label">Total Aduan</div></div>
  <div class="stat stat--amber"><div class="stat__num"><?= $stats['baru'] ?></div><div class="stat__label">Baru</div></div>
  <div class="stat stat--blue"><div class="stat__num"><?= $stats['proses'] ?></div><div class="stat__label">Diproses</div></div>
  <div class="stat stat--green"><div class="stat__num"><?= $stats['selesai'] ?></div><div class="stat__label">Selesai</div></div>
</div>

<div class="card">
  <div class="card__head">
    <h2>Daftar Aduan</h2>
    <span style="font-size:13px;color:#5d6b7a">Klik "Detail" untuk melihat isi lengkap</span>
  </div>
  <div class="table-wrap">
    <?php if (!$rows): ?>
      <div class="empty">Belum ada aduan masuk.</div>
    <?php else: ?>
      <table class="adm">
        <thead>
          <tr>
            <th>#</th><th>No. Tiket</th><th>Tanggal</th><th>Nama</th><th>Kategori</th><th>Lokasi</th><th>Status</th><th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $i => $a): ?>
            <?php $id = (int) $a['id']; $files = $a['files'] ?? []; ?>
            <tr>
              <td class="id-num"><?= $i + 1 ?></td>
              <td><b><?= e((string) $a['tracking']) ?></b></td>
              <td><?= e(fmt_date((string) ($a['tanggal'] ?? ''))) ?></td>
              <td><?= e((string) $a['nama']) ?></td>
              <td><?= e((string) $a['kategori']) ?></td>
              <td><?= e(mb_strimwidth((string) $a['lokasi'], 0, 28, '...')) ?></td>
              <td>
                <form method="post" action="dashboard.php" class="form-inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="status">
                  <input type="hidden" name="id" value="<?= $id ?>">
                  <select name="status" class="adm">
                    <option value="baru" <?= ($a['status'] ?? '') === 'baru' ? 'selected' : '' ?>>Baru</option>
                    <option value="proses" <?= ($a['status'] ?? '') === 'proses' ? 'selected' : '' ?>>Diproses</option>
                    <option value="selesai" <?= ($a['status'] ?? '') === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                  </select>
                  <button type="submit" class="btn btn--sm btn--line">Simpan</button>
                </form>
              </td>
              <td>
                <button type="button" class="btn btn--sm btn--line" onclick="showDetail(<?= $id ?>)">Detail</button>
                <form method="post" action="dashboard.php" class="form-inline" onsubmit="return confirm('Hapus aduan <?= e((string) $a['tracking']) ?>?')">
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

<div class="modal-back" id="detailModal">
  <div class="modal">
    <div class="modal__head">
      <h3 id="detailTitle">Detail Aduan</h3>
      <button type="button" class="modal__close" onclick="closeModal('detailModal')">&times;</button>
    </div>
    <div class="modal__body" id="detailBody"></div>
  </div>
</div>

<script>
var ADUAN_DATA = <?= json_encode(array_values($rows), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
var CATEGORY_LABEL = {
  'infrastruktur': 'Infrastruktur',
  'lingkungan': 'Lingkungan',
  'layanan': 'Layanan Publik',
  'keamanan': 'Keamanan',
  'lainnya': 'Lainnya'
};
function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
  return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
}); }
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
function showDetail(id) {
  var a = ADUAN_DATA.find(function (x) { return Number(x.id) === Number(id); });
  if (!a) return;
  var files = (a.files || []).map(function (f) {
    var p = '../data/lampiran/' + encodeURIComponent(f.saved);
    return '<a href="' + esc(p) + '" target="_blank" rel="noopener">&#128196; ' + esc(f.name) + ' (' + esc(f.size) + ' KB)</a>';
  }).join('<br>');
  var st = { 'baru': 'Baru', 'proses': 'Diproses', 'selesai': 'Selesai' }[a.status] || a.status;
  document.getElementById('detailTitle').textContent = 'Detail Aduan — ' + a.tracking;
  document.getElementById('detailBody').innerHTML =
    '<p><b>No. Tiket:</b> ' + esc(a.tracking) + '</p>' +
    '<p><b>Tanggal:</b> ' + esc(a.tanggal || '-') + '</p>' +
    '<p><b>Nama:</b> ' + esc(a.nama || '-') + '</p>' +
    '<p><b>NIK:</b> ' + esc(a.nik || '-') + '</p>' +
    '<p><b>No. HP:</b> ' + esc(a.hp || '-') + '</p>' +
    '<p><b>Kategori:</b> ' + esc(CATEGORY_LABEL[a.kategori] || a.kategori) + '</p>' +
    '<p><b>Lokasi:</b> ' + esc(a.lokasi || '-') + '</p>' +
    '<p><b>Status:</b> ' + esc(st) + '</p>' +
    '<p style="margin-top:10px"><b>Isi Aduan:</b></p>' +
    '<p style="white-space:pre-wrap;background:#f7fafc;border:1px solid #e3e9ee;border-radius:8px;padding:12px">' + esc(a.isi || '-') + '</p>' +
    '<p><b>Lampiran:</b><br>' + (files || '<em>Tidak ada</em>') + '</p>';
  openModal('detailModal');
}
document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeModal('detailModal'); } });
</script>
</div>
</body>
</html>