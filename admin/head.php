<?php
declare(strict_types=1);
require __DIR__ . '/content.php';
start_admin_session();
require_login();
$module = $module ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title><?= e($module === 'dashboard' ? 'Dashboard' : ucfirst($module)) ?> Admin &mdash; Desa Jongkat</title>
<link rel="stylesheet" href="admin.css">
</head>
<body>
<div class="admin-bar">
  <div class="admin-bar__inner">
    <div class="admin-bar__brand">
      <img src="../img/logo.svg" alt="Logo">
      <span>Desa Jongkat &mdash; Admin</span>
    </div>
    <nav class="admin-tabs">
      <a href="dashboard.php" class="<?= $module === 'dashboard' ? 'active' : '' ?>">Aduan</a>
      <a href="berita.php" class="<?= $module === 'berita' ? 'active' : '' ?>">Berita</a>
      <a href="agenda.php" class="<?= $module === 'agenda' ? 'active' : '' ?>">Agenda</a>
      <a href="layanan.php" class="<?= $module === 'layanan' ? 'active' : '' ?>">Layanan</a>
      <a href="pengaturan.php" class="<?= $module === 'pengaturan' ? 'active' : '' ?>">Pengaturan</a>
      <a href="password.php" class="<?= $module === 'password' ? 'active' : '' ?>">Password</a>
    </nav>
    <nav class="admin-bar__links">
      <a href="../index.html">Lihat situs</a>
      <a href="logout.php">Keluar</a>
    </nav>
  </div>
</div>

<div class="admin-wrap">
  <?= render_flash() ?>
