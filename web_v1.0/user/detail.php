<?php
/* ==========================================================================
   [BLOK 1] VALIDASI ID LAGU & INISIALISASI TABEL KOMENTAR
   Memastikan ID lagu valid dan membuat tabel song_comments jika belum ada.
   ========================================================================== */
require_once '../config/database.php';

$songId = isset($_GET['id']) && ctype_digit($_GET['id']) ? (int)$_GET['id'] : 0;
if ($songId <= 0) {
    header("Location: catalog.php");
    exit;
}

// Pastikan tabel ulasan komunitas tersedia
$pdo->exec("
    CREATE TABLE IF NOT EXISTS song_comments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        song_id INT NOT NULL,
        user_id INT NOT NULL,
        rating TINYINT NOT NULL DEFAULT 5,
        content TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

/* ==========================================================================
   [BLOK 2] PENGAMBILAN DETAIL LAGU & NAMA GAME
   ========================================================================== */
// Ambil detail lagu & nama gamenya
$stmt = $pdo->prepare("
    SELECT s.*, g.name AS game_name 
    FROM songs s 
    JOIN games g ON s.game_id = g.id 
    WHERE s.id = ?
");
$stmt->execute([$songId]);
$song = $stmt->fetch();

if (!$song) {
    header("Location: catalog.php");
    exit;
}

/* ==========================================================================
   [BLOK 3] PROSES SUBMIT ULASAN KOMUNITAS BARU (POST-REDIRECT-GET)
   ========================================================================== */
$commentError   = '';
$commentSuccess = isset($_GET['commented']) ? 'Ulasanmu berhasil ditambahkan!' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_comment'])) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }

    $rating  = (int)($_POST['rating'] ?? 5);
    $content = trim($_POST['comment'] ?? '');

    if ($rating < 1) {
        $rating = 1;
    } elseif ($rating > 5) {
        $rating = 5;
    }

    if ($content === '') {
        $commentError = 'Ulasan tidak boleh kosong.';
    } else {
        $ins = $pdo->prepare("INSERT INTO song_comments (song_id, user_id, rating, content) VALUES (?, ?, ?, ?)");
        $ins->execute([$songId, $_SESSION['user_id'], $rating, $content]);

        // Redirect agar tidak mengirim ulang data saat halaman di-refresh
        header("Location: detail.php?id=" . $songId . "&commented=1#ulasan");
        exit;
    }
}

/* ==========================================================================
   [BLOK 4] PENGAMBILAN ARTIKEL REVIEW ADMIN & ULASAN KOMUNITAS
   Mengambil artikel review resmi (published), komentar user, serta memecah
   daftar kelebihan (pros) dan kekurangan (cons) per baris.
   ========================================================================== */
// Ambil artikel review resmi dari admin (jika ada)
$stmtRev = $pdo->prepare("
    SELECT * FROM reviews 
    WHERE song_id = ? AND status = 'published' 
    ORDER BY created_at DESC 
    LIMIT 1
");
$stmtRev->execute([$songId]);
$adminReview = $stmtRev->fetch();

// Ambil daftar ulasan komunitas
$stmtCom = $pdo->prepare("
    SELECT c.*, u.name AS user_name 
    FROM song_comments c 
    JOIN users u ON c.user_id = u.id 
    WHERE c.song_id = ? 
    ORDER BY c.created_at DESC
");
$stmtCom->execute([$songId]);
$comments = $stmtCom->fetchAll();

// Pecah baris kelebihan & kekurangan
$prosList = $adminReview && trim($adminReview['pros']) !== ''
    ? array_filter(array_map('trim', explode("\n", $adminReview['pros'])))
    : [];
$consList = $adminReview && trim($adminReview['cons']) !== ''
    ? array_filter(array_map('trim', explode("\n", $adminReview['cons'])))
    : [];
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($song['title']) ?> — RhythmShowcase</title>
  <link rel="stylesheet" href="../assets/base.css?v=3">
  <link rel="stylesheet" href="../assets/user.css?v=5">
</head>
<body class="user-page">
  <!-- [BLOK 5] HEADER TERPUSAT -->
  <?php require_once '../includes/header.php'; ?>

  <main class="page-shell detail-shell">
    <!-- ====================================================================
         [BLOK 6] BREADCRUMB & HEADER INFORMASI UTAMA LAGU
         ==================================================================== -->
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="index.php">Home</a>
      <span>›</span>
      <a href="catalog.php">Katalog</a>
      <span>›</span>
      <a href="catalog.php?game=<?= (int)$song['game_id'] ?>"><?= e($song['game_name']) ?></a>
      <span>›</span>
      <span><?= e($song['title']) ?></span>
    </nav>

    <div class="song-detail-head">
      <div class="detail-cover">
        <?php if (!empty($song['cover_image'])): ?>
          <img src="../assets/covers/<?= e($song['cover_image']) ?>" alt="<?= e($song['title']) ?>">
        <?php else: ?>
          ♫
        <?php endif; ?>
      </div>

      <div class="detail-title">
        <span class="tag"><?= e(strtoupper($song['game_name'])) ?></span>
        <h1><?= e($song['title']) ?></h1>
        <p class="muted"><?= e($song['artist']) ?></p>
        <div class="tag-row">
          <span class="tag bright"><?= e($song['difficulty']) ?></span>
          <span class="tag">BPM <?= (int)$song['bpm'] ?></span>
          <?php if (!empty($song['pattern_count'])): ?>
            <span class="tag"><?= e($song['pattern_count']) ?></span>
          <?php endif; ?>
        </div>
      </div>

      <a class="button button-primary back-button" href="catalog.php">← Kembali ke Katalog</a>
    </div>

    <!-- [BLOK 7] TAB NAVIGASI INTERNAL HALAMAN DETAIL -->
    <div class="detail-tabs">
      <a class="selected" href="#artikel">Artikel</a>
      <a href="#pros-cons">Pros &amp; Cons</a>
      <a href="#panduan">Panduan Pemain</a>
      <a href="#ulasan">Ulasan Komunitas (<?= count($comments) ?>)</a>
    </div>

    <div class="detail-columns">
      <!-- ==================================================================
           [BLOK 8] KOLOM UTAMA: ARTIKEL REVIEW, EMBED YOUTUBE, PROS & CONS
           ================================================================== -->
      <div class="detail-main">
        <?php if ($adminReview): ?>
          <section class="detail-section" id="artikel">
            <h2><?= e($adminReview['title']) ?></h2>
            <p><?= e($adminReview['summary']) ?></p>

            <!-- Ekstraksi ID YouTube & Pemutar Iframe Langsung -->
            <?php if (!empty($adminReview['video_url'])): ?>
              <?php
                $ytId = '';
                if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $adminReview['video_url'], $matches)) {
                    $ytId = $matches[1];
                }
              ?>
              <?php if ($ytId): ?>
                <div class="yt-direct-player">
                  <iframe
                    src="https://www.youtube.com/embed/<?= e($ytId) ?>?rel=0"
                    title="Preview <?= e($song['title']) ?>"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    allowfullscreen>
                  </iframe>
                </div>
              <?php else: ?>
                <a class="video-placeholder" href="<?= e($adminReview['video_url']) ?>" target="_blank" rel="noopener">
                  <span class="play-icon">▶</span>
                  <small>TONTON PREVIEW GAMEPLAY DI YOUTUBE</small>
                </a>
              <?php endif; ?>
            <?php endif; ?>

            <h2>Ulasan Naratif</h2>
            <p style="white-space:pre-line;"><?= e($adminReview['body']) ?></p>
          </section>

          <!-- Kartu Kelebihan & Kekurangan -->
          <?php if ($prosList || $consList): ?>
            <section class="detail-section" id="pros-cons">
              <h2>Pros &amp; Cons</h2>
              <div class="pros-cons">
                <div class="info-card">
                  <h3 class="positive">+ Kelebihan</h3>
                  <ul>
                    <?php foreach ($prosList as $p): ?>
                      <li><?= e($p) ?></li>
                    <?php endforeach; ?>
                  </ul>
                </div>
                <div class="info-card">
                  <h3 class="negative">- Kekurangan</h3>
                  <ul>
                    <?php foreach ($consList as $c): ?>
                      <li><?= e($c) ?></li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              </div>
            </section>
          <?php endif; ?>
        <?php else: ?>
          <section class="detail-section" id="artikel">
            <h2>Ringkasan Lagu</h2>
            <p>Belum ada artikel review resmi dari admin untuk lagu ini. Jadilah yang pertama memberikan ulasan komunitas di panel sebelah kanan!</p>
          </section>
        <?php endif; ?>

        <!-- Panduan Setup Pemain -->
        <section class="detail-section" id="panduan">
          <h2>Player Guide &amp; Setup</h2>
          <div class="guide-grid">
            <div class="info-card">
              <span class="eyebrow">LEVEL</span>
              <strong><?= e($song['difficulty']) ?></strong>
              <p class="muted">Latih transisi sebelum mencoba full combo.</p>
            </div>
            <div class="info-card">
              <span class="eyebrow">BPM</span>
              <strong><?= (int)$song['bpm'] ?></strong>
              <p class="muted">Atur note speed sesuai kenyamananmu.</p>
            </div>
          </div>
        </section>
      </div>

      <!-- ==================================================================
           [BLOK 9] SIDEBAR KANAN: FAKTA LAGU & ULASAN KOMUNITAS
           ================================================================== -->
      <aside class="detail-aside">
        <section class="info-card">
          <h2>Info Lagu</h2>
          <dl class="song-facts">
            <dt>Game Origin</dt>
            <dd><?= e($song['game_name']) ?></dd>
            <dt>Durasi</dt>
            <dd><?= e($song['duration']) ?></dd>
            <dt>BPM</dt>
            <dd><?= (int)$song['bpm'] ?></dd>
            <dt>Kesulitan</dt>
            <dd><?= e($song['difficulty']) ?></dd>
            <dt>Ulasan Komunitas</dt>
            <dd><?= count($comments) ?></dd>
          </dl>
        </section>

        <!-- Daftar & Form Input Ulasan Komunitas -->
        <section class="info-card" id="ulasan">
          <h2>Ulasan Komunitas</h2>

          <?php if ($commentError): ?>
            <p class="negative" style="font-size:10px;"><?= e($commentError) ?></p>
          <?php endif; ?>
          <?php if ($commentSuccess): ?>
            <p class="positive" style="font-size:10px;"><?= e($commentSuccess) ?></p>
          <?php endif; ?>

          <?php if ($comments): ?>
            <?php foreach ($comments as $cm): ?>
              <div class="mini-review">
                <span class="avatar small"><?= e(strtoupper(mb_substr($cm['user_name'], 0, 1))) ?></span>
                <div>
                  <strong><?= e($cm['user_name']) ?> <span style="color:var(--gold);"><?= str_repeat('★', (int)$cm['rating']) ?></span></strong>
                  <p><?= e($cm['content']) ?></p>
                  <time><?= date('d M Y, H:i', strtotime($cm['created_at'])) ?></time>
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <p class="muted" style="font-size:10px;">Belum ada ulasan dari pemain.</p>
          <?php endif; ?>

          <hr style="border:0; border-top:1px solid var(--line); margin:12px 0;">

          <?php if (isset($_SESSION['user_id'])): ?>
            <form action="detail.php?id=<?= $songId ?>#ulasan" method="post">
              <label for="rating" style="display:block; font-size:10px; margin-bottom:4px;">Rating</label>
              <select id="rating" name="rating" style="width:100%; height:32px; padding:0 8px; margin-bottom:8px; font-size:11px;">
                <option value="5">★★★★★ (5/5)</option>
                <option value="4">★★★★☆ (4/5)</option>
                <option value="3">★★★☆☆ (3/5)</option>
                <option value="2">★★☆☆☆ (2/5)</option>
                <option value="1">★☆☆☆☆ (1/5)</option>
              </select>

              <label for="comment" style="display:block; font-size:10px; margin-bottom:4px;">Ulasan</label>
              <textarea id="comment" name="comment" rows="3" required placeholder="Tulis pendapatmu tentang chart lagu ini..." style="width:100%; padding:8px; font-size:11px; margin-bottom:8px;"></textarea>

              <button class="button button-primary full-button" type="submit" name="submit_comment">Kirim Ulasan</button>
            </form>
          <?php else: ?>
            <a class="button button-primary full-button" href="login.php">Masuk untuk Menulis Ulasan</a>
          <?php endif; ?>
        </section>
      </aside>
    </div>
  </main>

  <!-- [BLOK 10] FOOTER TERPUSAT -->
  <?php require_once '../includes/footer.php'; ?>
</body>
</html>