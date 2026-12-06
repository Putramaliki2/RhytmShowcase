<?php
require_once '../config/database.php';

if (isset($_SESSION['user_id'])) {
    header("Location: " . (($_SESSION['role'] ?? '') === 'admin' ? '../admin/dashboard.php' : 'index.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email dan kata sandi wajib diisi.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['role']      = $user['role'];

            header("Location: " . ($user['role'] === 'admin' ? '../admin/dashboard.php' : 'index.php'));
            exit;
        } else {
            $error = 'Email atau kata sandi tidak sesuai.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk — RhythmShowcase</title>
  <link rel="stylesheet" href="../assets/base.css?v=3">
  <link rel="stylesheet" href="../assets/user.css?v=5">
</head>
<body class="auth-page">
  <!-- [BLOK 2] HEADER HALAMAN LOGIN -->
  <header class="auth-header">
    <a class="brand" href="index.php"><span class="brand-mark">♫</span> RhythmShowcase</a>
    <a class="text-link" href="index.php">← Kembali ke Home</a>
  </header>

  <!-- [BLOK 3] FORM LOGIN PENGGUNA -->
  <main class="auth-main">
    <p class="eyebrow">AKUN PENGGUNA</p>
    <h1>Selamat Datang Kembali</h1>
    <p class="muted">Masuk untuk menulis ulasan lagu dan berdiskusi bersama pemain lainnya.</p>

    <div class="auth-card">
      <h2>Masuk ke Akun</h2>
      <p class="muted">Masukkan email dan kata sandi yang terdaftar.</p>

      <?php if ($error): ?>
        <p class="negative" style="font-size:10px; margin-bottom:10px;"><?= e($error) ?></p>
      <?php endif; ?>

      <form action="login.php" method="post">
        <label for="login-email">Email</label>
        <input id="login-email" name="email" type="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="nama@email.com" required>

        <label for="login-password">Kata Sandi</label>
        <input id="login-password" name="password" type="password" placeholder="Masukkan kata sandi" required>

        <button type="submit">Masuk →</button>
      </form>

      <p class="signup-copy">Belum punya akun? <a href="register.php">Daftar sekarang</a></p>
      <div class="or-divider">atau</div>
      <a class="text-link" href="../admin/login.php">Masuk sebagai Administrator →</a>
    </div>
  </main>

  <!-- [BLOK 4] FOOTER TERPUSAT -->
  <?php require_once '../includes/footer.php'; ?>
</body>
</html>
