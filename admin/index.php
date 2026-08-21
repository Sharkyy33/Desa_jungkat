<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
start_admin_session();

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$locked = is_locked_out();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($locked) {
        $mins = (int) ceil(((int) cfg('lockout_minutes', 15) * 60 - (time() - ((json_decode(@file_get_contents(attempts_file()) ?: '[]', true)[client_ip()]['first'] ?? time())))) / 60);
        $error = 'Terlalu banyak percobaan. Coba lagi dalam ' . max(1, $mins) . ' menit.';
    } elseif (!verify_csrf()) {
        $error = 'Sesi tidak valid. Silakan muat ulang halaman.';
    } else {
        $user = trim((string) ($_POST['username'] ?? ''));
        $pass = (string) ($_POST['password'] ?? '');
        if (hash_equals(cfg('admin_user', ''), $user) && password_verify($pass, cfg('admin_password_hash', ''))) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = cfg('admin_user', 'admin');
            $_SESSION['created'] = time();
            reset_login_attempts();
            header('Location: dashboard.php');
            exit;
        }
        record_failed_login();
        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Login Admin &mdash; Desa Jongkat</title>
<link rel="stylesheet" href="admin.css">
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <div class="brand">
      <img src="../img/logo.svg" alt="Logo">
      <div class="brand__name">Desa Jongkat</div>
    </div>
    <p class="login-title">Portal Admin &mdash; Masuk untuk mengelola aduan warga</p>

    <?php if ($error !== ''): ?>
      <div class="alert alert--error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="index.php" autocomplete="off">
      <?= csrf_field() ?>
      <div class="form-group">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" required autofocus autocomplete="username">
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required autocomplete="current-password">
      </div>
      <button type="submit" class="btn-login" <?= $locked ? 'disabled' : '' ?>>Masuk</button>
    </form>

    <a class="login-back" href="../index.html">&larr; Kembali ke situs</a>
  </div>
</div>
</body>
</html>
