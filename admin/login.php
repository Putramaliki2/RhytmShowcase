<?php
/* ==========================================================================
   [BLOK 1] VERIFIKASI KREDENSIAL & ROLE ADMINISTRATOR
   Memeriksa kecocokan email, password, dan memastikan role adalah 'admin'.
   ========================================================================== */
require_once '../config/database.php';

if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'admin') {
    header("Location: dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email dan kata sandi administrator wajib diisi.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin' LIMIT 1");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['user_id']   = $admin['id'];
            $_SESSION['user_name'] = $admin['name'];
            $_SESSION['role']      = 'admin';

            header("Location: dashboard.php");
            exit;
        } else {
            $error = 'Kredensial administrator tidak valid.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login Admin — RhythmShowcase</title>
  <link rel="stylesheet" href="../assets/base.css?v=3">
  <link rel="stylesheet" href="../assets/admin.css?v=3">
</head>
<body class="auth-page">
  <!-- [BLOK 2] HEADER LOGIN ADMIN -->
  <header class="auth-header">
    <a class="brand" href="../user/index.php"><span class="brand-mark">♫</span> RhythmShowcase</a>
    <a class="text-link" href="../user/index.php">← Kembali ke Home</a>
  </header>

  <!-- [BLOK 3] FORM AUTENTIKASI ADMIN -->
  <main class="auth-main">
    <p class="eyebrow">PANEL ADMINISTRATOR</p>
    <h1>Masuk sebagai Admin</h1>
    <p class="muted">Kelola katalog lagu, daftar game, dan artikel review.</p>

    <div class="auth-card">
      <h2>Autentikasi Admin</h2>
      <p class="muted">Gunakan kredensial administrator yang terdaftar.</p>

      <?php if ($error): ?>
        <p class="negative" style="font-size:10px; margin-bottom:10px;"><?= e($error) ?></p>
      <?php endif; ?>

      <form action="login.php" method="post">
        <label for="admin-email">Email</label>
        <input id="admin-email" name="email" type="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="admin@rhythmshowcase.local" required>

        <label for="admin-password">Kata Sandi</label>
        <input id="admin-password" name="password" type="password" placeholder="Masukkan kata sandi" required>

        <button type="submit">Masuk ke Dashboard</button>
      </form>

      <div class="or-divider">atau</div>
      <a class="text-link" href="../user/login.php">Masuk sebagai Pengguna biasa →</a>
    </div>
  </main>

  <!-- [BLOK 4] FOOTER LOGIN ADMIN -->
  <footer class="auth-footer">
    <a class="brand" href="../user/index.php"><span class="brand-mark">♫</span> RhythmShowcase</a>
    <small>© 2026 RhythmShowcase</small>
  </footer>
</body>
</html>
