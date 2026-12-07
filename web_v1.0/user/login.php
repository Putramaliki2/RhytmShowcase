<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

// Jika sudah login, langsung arahkan sesuai role (admin -> dashboard, user -> index)
if (isset($_SESSION['user_id'])) {
    redirectByRole($_SESSION['role'] ?? 'user', 'index.php', '../admin/dashboard.php');
}

$error   = '';
$success = isset($_GET['registered']) ? 'Pendaftaran berhasil! Silakan masuk menggunakan akunmu.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = processLogin($pdo, $_POST['email'] ?? '', $_POST['password'] ?? '');
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk RhythmShowcase</title>
  <link rel="stylesheet" href="../assets/base.css?v=3">
  <link rel="stylesheet" href="../assets/user.css?v=5">
</head>
<body class="auth-page">
  <header class="site-header auth-header">
    <a class="brand" href="index.php"><span class="brand-mark">♫</span> RhythmShowcase</a>
    <a class="text-link" href="index.php">← Kembali ke Home</a>
  </header>

  <main class="auth-main">
    <p class="eyebrow">AKUN PENGGUNA</p>
    <h1>Selamat Datang Kembali</h1>
    <p class="muted">Masuk untuk menulis ulasan lagu atau mengelola konten sesuai peran akunmu.</p>

    <form class="auth-card" action="login.php" method="post">
      <h2>Masuk ke Akun</h2>
      <p class="muted">Masukkan email dan kata sandi yang terdaftar.</p>

      <?php if ($success): ?>
        <div class="warning-note" style="margin-bottom:12px;">
          <strong>Berhasil:</strong> <?= e($success) ?>
        </div>
      <?php endif; ?>

      <?php if ($error): ?>
        <div class="warning-note" style="margin-bottom:12px; border-color:#f26a73; color:#ff9ea5;">
          <strong>Gagal:</strong> <?= e($error) ?>
        </div>
      <?php endif; ?>

      <label for="email">Email</label>
      <input id="email" name="email" type="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="nama@email.com" required>

      <label for="password">Kata Sandi</label>
      <input id="password" name="password" type="password" placeholder="Masukkan kata sandi" required>

      <button type="submit">Masuk →</button>

      <p class="muted" style="margin-top:14px; font-size:10px;">
        Belum punya akun? <a class="text-link" href="register.php">Daftar sekarang</a>
      </p>
    </form>
  </main>

  <footer class="auth-footer">
    <a class="brand" href="index.php"><span class="brand-mark">♫</span> RhythmShowcase</a>
    <nav style="display:flex; gap:16px; font-size:10px;">
      <a href="index.php">Home</a>
      <a href="catalog.php">Katalog</a>
    </nav>
    <small>© 2026 RhythmShowcase</small>
  </footer>
</body>
</html>