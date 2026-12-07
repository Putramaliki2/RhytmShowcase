<?php
/* ==========================================================================
   [BLOK 1] PENGAMBILAN PARAMETER FILTER URL & DATA REFERENSI
   Membaca parameter pencarian (q), filter game, dan tingkat kesulitan (diff).
   ========================================================================== */
require_once '../config/database.php';

$q          = trim($_GET['q'] ?? '');
$gameFilter = isset($_GET['game']) && ctype_digit($_GET['game']) ? (int)$_GET['game'] : 0;
$diffFilter = trim($_GET['diff'] ?? '');

$games = $pdo->query("SELECT id, name FROM games ORDER BY name ASC")->fetchAll();
$difficulties = ['Pemula', 'Normal', 'Hard', 'Veteran', 'Master'];

/* ==========================================================================
   [BLOK 2] PENYUSUNAN QUERY DINAMIS BERDASARKAN FILTER AKTIF
   Menggabungkan klausa WHERE secara aman menggunakan prepared statement PDO.
   ========================================================================== */
$where  = [];
$params = [];

if ($q !== '') {
    $where[]  = "(s.title LIKE ? OR s.artist LIKE ? OR g.name LIKE ?)";
    $like     = "%{$q}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($gameFilter > 0) {
    $where[]  = "s.game_id = ?";
    $params[] = $gameFilter;
}

if ($diffFilter !== '') {
    $where[]  = "s.difficulty = ?";
    $params[] = $diffFilter;
}

$sql = "
    SELECT s.*, g.name AS game_name 
    FROM songs s 
    JOIN games g ON s.game_id = g.id
";
if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY s.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$songs = $stmt->fetchAll();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Katalog Lagu — RhythmShowcase</title>
  <link rel="stylesheet" href="../assets/base.css?v=3">
  <link rel="stylesheet" href="../assets/user.css?v=5">
</head>
<body class="user-page">
  <!-- [BLOK 3] HEADER TERPUSAT -->
  <?php require_once '../includes/header.php'; ?>

  <main class="page-shell">
    <!-- [BLOK 4] BREADCRUMB & JUDUL HALAMAN KATALOG -->
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="index.php">Home</a>
      <span>›</span>
      <span>Katalog</span>
    </nav>

    <div class="catalog-heading">
      <div>
        <h1>Katalog Lagu</h1>
        <p class="muted">Telusuri koleksi lagu rhythm game lengkap beserta informasi BPM dan tingkat kesulitannya.</p>
      </div>
      <span class="count-pill"><?= count($songs) ?> Lagu Ditemukan</span>
    </div>

    <!-- ====================================================================
         [BLOK 5] BAR PENCARIAN & DROPDOWN FILTER GAME + DIFFICULTY
         ==================================================================== -->
    <div class="catalog-tools">
      <form action="catalog.php" method="get" style="display:grid; gap:10px;">
        <div class="search-bar" style="margin-bottom:0;">
          <input name="q" type="search" value="<?= e($q) ?>" placeholder="Filter berdasarkan judul lagu atau komposer...">
          <button class="icon-button" type="submit" aria-label="Cari">⌕</button>
        </div>

        <div class="filter-row">
          <!-- Dropdown Filter Game -->
          <select name="game" class="select-chip" aria-label="Filter Game" onchange="this.form.submit()" style="cursor:pointer; padding-right:14px;">
            <option value="">Semua Game</option>
            <?php foreach ($games as $g): ?>
              <option value="<?= (int)$g['id'] ?>" <?= $gameFilter === (int)$g['id'] ? 'selected' : '' ?>>
                <?= e($g['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>

          <!-- Dropdown Filter Difficulty -->
          <select name="diff" class="select-chip" aria-label="Filter Difficulty" onchange="this.form.submit()" style="cursor:pointer; padding-right:14px;">
            <option value="">Semua Difficulty</option>
            <?php foreach ($difficulties as $d): ?>
              <option value="<?= e($d) ?>" <?= $diffFilter === $d ? 'selected' : '' ?>>
                <?= e($d) ?>
              </option>
            <?php endforeach; ?>
          </select>

          <!-- Tombol Reset Filter -->
          <?php if ($q !== '' || $gameFilter > 0 || $diffFilter !== ''): ?>
            <a class="select-chip" href="catalog.php" style="color:var(--cyan); border-color:#2a5875;">
              Reset Filter <span>✕</span>
            </a>
          <?php endif; ?>
        </div>
      </form>
    </div>

    <!-- ====================================================================
         [BLOK 6] GRID DAFTAR KARTU LAGU HASIL FILTER
         ==================================================================== -->
    <?php if ($songs): ?>
      <div class="song-grid catalog-grid">
        <?php foreach ($songs as $song): ?>
          <article class="song-card">
            <a href="detail.php?id=<?= (int)$song['id'] ?>">
              <div class="cover-art <?= e($song['cover_theme']) ?>">
                <?php if (!empty($song['cover_image'])): ?>
                  <img src="../assets/covers/<?= e($song['cover_image']) ?>" alt="<?= e($song['title']) ?>">
                <?php else: ?>
                  <span>♫</span>
                <?php endif; ?>
                <small><?= e(strtoupper($song['title'])) ?></small>
              </div>
              <div class="song-card-body">
                <h3><?= e($song['title']) ?></h3>
                <p class="muted"><?= e($song['game_name']) ?> · <?= (int)$song['bpm'] ?> BPM · <?= e($song['duration']) ?></p>
                <div class="tag-row">
                  <span class="tag bright"><?= e($song['difficulty']) ?></span>
                  <span class="tag"><?= e($song['artist']) ?></span>
                </div>
              </div>
            </a>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="info-card" style="padding:24px; text-align:center;">
        <h3>Lagu tidak ditemukan</h3>
        <p class="muted">Coba ubah kata kunci pencarian atau reset filter game &amp; difficulty yang dipilih.</p>
        <a class="button button-primary" href="catalog.php">Reset Filter</a>
      </div>
    <?php endif; ?>
  </main>

  <!-- [BLOK 7] FOOTER TERPUSAT -->
  <?php require_once '../includes/footer.php'; ?>
</body>
</html>
