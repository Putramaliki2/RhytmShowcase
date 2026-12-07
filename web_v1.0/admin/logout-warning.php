<?php
/* ==========================================================================
   [BLOK 1] PROTEKSI ADMIN & PROSES DESTROY SESI SAAT KONFIRMASI LOGOUT
   ========================================================================== */
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_logout'])) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit;
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Konfirmasi Logout — RhythmShowcase Admin</title>
  <link rel="stylesheet" href="../assets/base.css?v=3">
  <link rel="stylesheet" href="../assets/admin.css?v=3">
</head>
<body class="warning-page">
  <!-- [BLOK 2] MODAL KONFIRMASI KELUAR DARI PANEL ADMIN -->
  <div class="warning-modal">
    <div class="warning-icon">!</div>
    <div class="warning-label">KONFIRMASI SESI ADMIN</div>
    <h1>Keluar dari Panel Administrator?</h1>
    <p class="muted">Kamu akan keluar dari sesi <strong><?= e($_SESSION['user_name']) ?></strong> dan perlu masuk kembali untuk mengelola katalog lagu maupun review.</p>

    <form action="logout-warning.php" method="post" class="button-row">
      <a class="button button-primary" href="dashboard.php">Tetap di Panel</a>
      <button class="button button-warning" type="submit" name="confirm_logout">Ya, Keluar Sekarang</button>
    </form>
  </div>
</body>
</html>
