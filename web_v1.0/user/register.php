<?php
/* ==========================================================================
   [BLOK 1] VALIDASI DATA & PROSES REGISTRASI PENGGUNA BARU
   Memeriksa panjang nama, format email, kecocokan password, dan menyimpan
   akun baru dengan hash password aman.
   ========================================================================== */
require_once '../config/database.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (strlen($name) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        $error = 'Nama (min 3 karakter), email valid, dan kata sandi (min 6 karakter) wajib diisi.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi kata sandi tidak cocok.';
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);

        if ($check->fetch()) {
            $error = 'Email sudah terdaftar. Silakan masuk.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins  = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'user')");
            $ins->execute([$name, $email, $hash]);

            $_SESSION['user_id']   = $pdo->lastInsertId();
            $_SESSION['user_name'] = $name;
            $_SESSION['role']      = 'user';

            header("Location: index.php");
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Daftar Akun RhythmShowcase</title>
  <link rel="stylesheet" href="../assets/base.css?v=3">
  <link rel="stylesheet" href="../assets/user.css?v=5">
</head>
<body class="auth-page">
  <!-- [BLOK 2] HEADER HALAMAN REGISTRASI -->
  <header class="auth-header">
    <a class="brand" href="index.php"><span class="brand-mark">♫</span> RhythmShowcase</a>
    <a class="text-link" href="index.php">← Kembali ke Home</a>
  </header>

  <!-- [BLOK 3] FORM REGISTRASI PENGGUNA -->
  <main class="auth-main">
    <p class="eyebrow">BERGABUNG BERSAMA KAMI</p>
    <h1>Buat Akun Baru</h1>
    <p class="muted">Daftar gratis untuk membagikan ulasan chart dan rating lagu favoritmu.</p>

    <div class="auth-card">
      <h2>Registrasi Pemain</h2>
      <p class="muted">Lengkapi data di bawah ini untuk membuat akun.</p>

      <?php if ($error): ?>
        <p class="negative" style="font-size:10px; margin-bottom:10px;"><?= e($error) ?></p>
      <?php endif; ?>

      <form action="register.php" method="post">
        <label for="reg-name">Nama Tampilan</label>
        <input id="reg-name" name="name" type="text" value="<?= e($_POST['name'] ?? '') ?>" minlength="3" placeholder="Contoh: MikuLover" required>

        <label for="reg-email">Email</label>
        <input id="reg-email" name="email" type="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="nama@email.com" required>

        <label for="reg-password">Kata Sandi (minimal 6 karakter)</label>
        <input id="reg-password" name="password" type="password" minlength="6" placeholder="Buat kata sandi" required>

        <label for="reg-confirm">Konfirmasi Kata Sandi</label>
        <input id="reg-confirm" name="confirm_password" type="password" minlength="6" placeholder="Ulangi kata sandi" required>

        <button type="submit">Daftar Sekarang →</button>
      </form>

      <p class="signup-copy">Sudah memiliki akun? <a href="login.php">Masuk di sini</a></p>
    </div>
  </main>

  <!-- [BLOK 4] FOOTER TERPUSAT -->
  <?php require_once '../includes/footer.php'; ?>
</body>
</html>
