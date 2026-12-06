<?php
/* ==========================================================================
   [BLOK 1] PROTEKSI ADMIN, VALIDASI ID & EKSEKUSI HAPUS REVIEW
   Memeriksa validitas review yang akan dihapus dan menjalankan query DELETE
   saat admin menekan tombol konfirmasi.
   ========================================================================== */
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit;
}

$reviewId = isset($_GET['id']) && ctype_digit($_GET['id']) ? (int)$_GET['id'] : 0;
if ($reviewId <= 0) {
    header("Location: dashboard.php");
    exit;
}

$stmt = $pdo->prepare("
    SELECT r.*, s.title AS song_title, g.name AS game_name 
    FROM reviews r 
    JOIN songs s ON r.song_id = s.id 
    JOIN games g ON s.game_id = g.id 
    WHERE r.id = ?
");
$stmt->execute([$reviewId]);
$review = $stmt->fetch();

if (!$review) {
    header("Location: dashboard.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    $del = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
    $del->execute([$reviewId]);
    header("Location: dashboard.php?deleted=1");
    exit;
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Hapus Review — RhythmShowcase Admin</title>
  <link rel="stylesheet" href="../assets/base.css?v=3">
  <link rel="stylesheet" href="../assets/admin.css?v=3">
</head>
<body class="warning-page">
  <!-- [BLOK 2] MODAL DIALOG KONFIRMASI HAPUS PERMANEN -->
  <div class="warning-modal">
    <div class="warning-icon">!</div>
    <div class="warning-label">KONFIRMASI PENGHAPUSAN</div>
    <h1>Hapus artikel review ini?</h1>
    <p class="muted">Artikel berikut akan dihapus secara permanen dan tidak lagi tampil di halaman detail lagu:</p>

    <div class="warning-note">
      <strong><?= e($review['title']) ?></strong>
      <ul>
        <li>Lagu: <?= e($review['song_title']) ?> (<?= e($review['game_name']) ?>)</li>
        <li>Status saat ini: <?= strtoupper(e($review['status'])) ?></li>
      </ul>
    </div>

    <form action="confirm-delete.php?id=<?= $reviewId ?>" method="post" class="button-row">
      <a class="button button-primary" href="dashboard.php">Batalkan</a>
      <button class="button button-warning" type="submit" name="confirm_delete">Hapus Permanen</button>
    </form>
  </div>
</body>
</html>
