<?php
/* ==========================================================================
   [BLOK 1] PROTEKSI SESI ADMIN & STATISTIK RINGKASAN KONTEN
   Memvalidasi role admin lalu menghitung total lagu, game, review, & komentar.
   ========================================================================== */
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit;
}

$totalSongs    = (int)$pdo->query("SELECT COUNT(*) FROM songs")->fetchColumn();
$totalGames    = (int)$pdo->query("SELECT COUNT(*) FROM games")->fetchColumn();
$totalReviews  = (int)$pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
$totalComments = (int)$pdo->query("SELECT COUNT(*) FROM song_comments")->fetchColumn();

/* ==========================================================================
   [BLOK 2] FILTER & QUERY DAFTAR ARTIKEL REVIEW
   Menyaring daftar review berdasarkan kata kunci, game, dan status publikasi.
   ========================================================================== */
$q          = trim($_GET['q'] ?? '');
$gameFilter = isset($_GET['game']) && ctype_digit($_GET['game']) ? (int)$_GET['game'] : 0;
$statusFilt = trim($_GET['status'] ?? '');

$where  = [];
$params = [];

if ($q !== '') {
    $where[]  = "(r.title LIKE ? OR s.title LIKE ?)";
    $params[] = "%{$q}%";
    $params[] = "%{$q}%";
}
if ($gameFilter > 0) {
    $where[]  = "s.game_id = ?";
    $params[] = $gameFilter;
}
if ($statusFilt !== '') {
    $where[]  = "r.status = ?";
    $params[] = $statusFilt;
}

$sql = "
    SELECT r.*, s.title AS song_title, s.difficulty, g.name AS game_name 
    FROM reviews r 
    JOIN songs s ON r.song_id = s.id 
    JOIN games g ON s.game_id = g.id
";
if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY r.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reviews = $stmt->fetchAll();

$games = $pdo->query("SELECT id, name FROM games ORDER BY name ASC")->fetchAll();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard — RhythmShowcase Admin</title>
  <link rel="stylesheet" href="../assets/base.css?v=3">
  <link rel="stylesheet" href="../assets/admin.css?v=3">
</head>
<body class="admin-page">
  <!-- [BLOK 3] TOPBAR & SIDEBAR NAVIGASI ADMIN -->
  <header class="admin-topbar">
    <a class="brand" href="../user/index.php"><span class="brand-mark">♫</span> RhythmShowcase</a>
    <div class="admin-breadcrumb">Admin <span>/</span> Dashboard</div>
    <a class="avatar" href="dashboard.php" aria-label="Profil admin">A</a>
  </header>

  <aside class="admin-sidebar">
    <p class="eyebrow">ADMIN PANEL</p>
    <nav aria-label="Navigasi admin">
      <a class="selected" href="dashboard.php"><span>▦</span> Dashboard</a>
      <a href="review.php"><span>♫</span> Review Lagu</a>
      <a href="games.php"><span>◈</span> Game &amp; Lagu</a>
      <a href="settings.php"><span>⚙</span> Pengaturan</a>
    </nav>
    <div class="admin-user"><span class="avatar">A</span><div><strong><?= e($_SESSION['user_name']) ?></strong><small>Administrator</small></div></div>
    <a class="logout-link" href="logout-warning.php">↪ <span>Logout</span></a>
  </aside>

  <!-- ======================================================================
       [BLOK 4] AREA KONTEN UTAMA: KARTU STATISTIK & TABEL REVIEW
       ====================================================================== -->
  <main class="admin-content">
    <div class="admin-heading">
      <div>
        <h1>Dashboard Konten</h1>
        <p class="muted">Ringkasan katalog lagu, review resmi, dan aktivitas komunitas.</p>
      </div>
      <a class="button button-primary" href="review.php">+ Tulis Review Baru</a>
    </div>

    <?php if (isset($_GET['saved'])): ?>
      <div class="warning-note" style="margin-bottom:14px;"><strong>Berhasil:</strong> Data review lagu telah disimpan.</div>
    <?php endif; ?>
    <?php if (isset($_GET['deleted'])): ?>
      <div class="warning-note" style="margin-bottom:14px;"><strong>Dihapus:</strong> Artikel review telah dihapus dari sistem.</div>
    <?php endif; ?>

    <!-- Kartu Statistik -->
    <section class="stats-grid" aria-label="Statistik konten">
      <div class="stat-card">
        <span>Total Lagu</span>
        <strong><?= $totalSongs ?></strong>
        <small>Terdaftar di katalog</small>
      </div>
      <div class="stat-card">
        <span>Game Rhythm</span>
        <strong><?= $totalGames ?></strong>
        <small>Kategori game aktif</small>
      </div>
      <div class="stat-card">
        <span>Artikel Review</span>
        <strong><?= $totalReviews ?></strong>
        <small>Published &amp; Draft</small>
      </div>
      <div class="stat-card">
        <span>Ulasan Pemain</span>
        <strong><?= $totalComments ?></strong>
        <small>Komentar komunitas</small>
      </div>
    </section>

    <!-- Filter & Tabel Daftar Artikel Review -->
    <section class="admin-list-section">
      <div class="section-heading">
        <h2>Daftar Artikel Review</h2>
      </div>

      <form class="admin-filters" action="dashboard.php" method="get">
        <input name="q" type="search" value="<?= e($q) ?>" placeholder="Cari judul artikel atau lagu...">
        <select name="game">
          <option value="">Semua Game</option>
          <?php foreach ($games as $g): ?>
            <option value="<?= (int)$g['id'] ?>" <?= $gameFilter === (int)$g['id'] ? 'selected' : '' ?>><?= e($g['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <select name="status">
          <option value="">Semua Status</option>
          <option value="published" <?= $statusFilt === 'published' ? 'selected' : '' ?>>Published</option>
          <option value="draft" <?= $statusFilt === 'draft' ? 'selected' : '' ?>>Draft</option>
        </select>
        <button class="button button-secondary" type="submit">Terapkan Filter</button>
      </form>

      <div class="table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Judul Review &amp; Lagu</th>
              <th>Game</th>
              <th>Kesulitan</th>
              <th>Status</th>
              <th>Tanggal</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($reviews): ?>
              <?php foreach ($reviews as $r): ?>
                <tr>
                  <td>
                    <div class="table-title">
                      <span class="table-icon">♫</span>
                      <div>
                        <strong><?= e($r['title']) ?></strong>
                        <small><?= e($r['song_title']) ?></small>
                      </div>
                    </div>
                  </td>
                  <td><?= e($r['game_name']) ?></td>
                  <td><?= e($r['difficulty']) ?></td>
                  <td>
                    <span class="status <?= $r['status'] === 'published' ? 'published' : 'draft' ?>">
                      <?= strtoupper(e($r['status'])) ?>
                    </span>
                  </td>
                  <td><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                  <td>
                    <a class="table-action" href="review.php?id=<?= (int)$r['id'] ?>">Edit</a>
                    <a class="table-action delete-action" href="confirm-delete.php?id=<?= (int)$r['id'] ?>">Hapus</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="6" style="text-align:center; padding:18px;">Belum ada artikel review. Klik <strong>+ Tulis Review Baru</strong> untuk memulai.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</body>
</html>
