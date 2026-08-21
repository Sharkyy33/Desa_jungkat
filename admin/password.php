<?php
declare(strict_types=1);
$module = 'password';
require __DIR__ . '/head.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('error', 'Sesi tidak valid. Muat ulang halaman lalu coba lagi.');
    } else {
        $old = (string) ($_POST['old_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $conf = (string) ($_POST['confirm_password'] ?? '');
        $current = cfg('admin_password_hash', '');
        if (!password_verify($old, $current)) {
            flash('error', 'Password lama salah.');
        } elseif (strlen($new) < 8) {
            flash('error', 'Password baru minimal 8 karakter.');
        } elseif ($new !== $conf) {
            flash('error', 'Konfirmasi password tidak cocok.');
        } else {
            $hash = password_hash($new, PASSWORD_BCRYPT);
            $f = __DIR__ . '/../data/admin_pass.php';
            if (@file_put_contents($f, "<?php\nif (!defined('DJ_CTX')) { http_response_code(403); exit; }\nreturn '$hash';\n") !== false) {
                flash('ok', 'Password berhasil diganti.');
            } else {
                flash('error', 'Gagal menyimpan password baru.');
            }
        }
    }
    header('Location: password.php');
    exit;
}
?>
<div class="card" style="max-width:520px">
  <div class="card__head"><h2>Ganti Password</h2></div>
  <form method="post" action="password.php">
    <?= csrf_field() ?>
    <div class="modal__body">
      <div class="form-group">
        <label for="old_password">Password lama</label>
        <input type="password" id="old_password" name="old_password" required autocomplete="current-password">
      </div>
      <div class="form-group">
        <label for="new_password">Password baru (min. 8 karakter)</label>
        <input type="password" id="new_password" name="new_password" required minlength="8" autocomplete="new-password">
      </div>
      <div class="form-group">
        <label for="confirm_password">Ulangi password baru</label>
        <input type="password" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password">
      </div>
    </div>
    <div class="modal__foot">
      <button type="submit" class="btn btn--amber">Simpan Password</button>
    </div>
  </form>
</div>
</div>
</body>
</html>
