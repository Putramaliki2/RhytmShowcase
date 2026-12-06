<?php
/* ==========================================================================
   [BLOK 1] KONEKSI DATABASE & CEK KOLOM COVER GAME
   Menghubungkan ke database dan memastikan kolom cover_image tersedia.
   ========================================================================== */
require_once '../config/database.php';

// Pastikan kolom cover_image tersedia di tabel games
$colCheck = $pdo->query("SHOW COLUMNS FROM games LIKE 'cover_image'")->fetch();
if (!$colCheck) {
    $pdo->exec("ALTER TABLE games ADD COLUMN cover_image VARCHAR(255) NULL AFTER description");
}

/* ==========================================================================
   [BLOK 2] PENGAMBILAN DATA UNTUK SLIDER GAME, LAGU POPULER, & ARTIKEL
   Mengambil data game untuk slider hero, 4 lagu terbaru, dan 3 artikel review.
   ========================================================================== */
// Ambil daftar game untuk filter & slider
$games = $pdo->query("SELECT id, name, cover_image FROM games ORDER BY name ASC")->fetchAll();

// Prioritaskan game yang sudah memiliki gambar cover/logo untuk ditampilkan di slider
$sliderGames = array_values(array_filter($games, function ($g) {
    return !empty($g['cover_image']);
}));
if (empty($sliderGames)) {
    $sliderGames = $games;
}

// Ambil 4 lagu populer / terbaru
$popularSongs = $pdo->query("
    SELECT s.*, g.name AS game_name 
    FROM songs s 
    JOIN games g ON s.game_id = g.id 
    ORDER BY s.id DESC 
    LIMIT 4
")->fetchAll();

// Ambil 3 artikel review terbaru yang berstatus published
$latestArticles = $pdo->query("
    SELECT r.*, s.title AS song_title, g.name AS game_name 
    FROM reviews r 
    JOIN songs s ON r.song_id = s.id 
    JOIN games g ON s.game_id = g.id 
    WHERE r.status = 'published' 
    ORDER BY r.created_at DESC 
    LIMIT 3
")->fetchAll();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>RhythmShowcase — Katalog &amp; Review Lagu Rhythm Game</title>
  <link rel="stylesheet" href="../assets/base.css?v=3">
  <link rel="stylesheet" href="../assets/user.css?v=6">
</head>
<body class="user-page">
  <!-- [BLOK 3] HEADER TERPUSAT (Menyembunyikan search bar di halaman Home) -->
  <?php
    $hideHeaderSearch = true;
    require_once '../includes/header.php';
  ?>

  <main class="page-shell">
    <!-- ====================================================================
         [BLOK 4] HERO SECTION & SLIDER LOGO GAME
         ==================================================================== -->
    <section class="home-hero">
      <div class="hero-copy">
        <p class="eyebrow">PORTAL RHYTHM GAME</p>
        <h1>Temukan, Pelajari, dan Ulas Lagu Rhythm Game Favoritmu.</h1>
        <p class="muted">Jelajahi katalog lagu lintas game, cek detail BPM serta tingkat kesulitan chart, dan baca ulasan lengkap sebelum bermain.</p>

        <!-- Chip Pintasan Filter Berdasarkan Game -->
        <div class="filter-row" style="margin-top:20px;">
          <?php foreach (array_slice($games, 0, 4) as $g): ?>
            <a class="select-chip" href="catalog.php?game=<?= (int)$g['id'] ?>">
              <?= e($g['name']) ?> <span>→</span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Slider Galeri Cover / Logo Game -->
      <aside class="game-slider" id="hero-game-slider" aria-label="Galeri Game">
        <div class="game-slider-track" id="game-slider-track">
          <?php if ($sliderGames): ?>
            <?php foreach ($sliderGames as $sg): ?>
              <a class="game-slide" href="catalog.php?game=<?= (int)$sg['id'] ?>" title="<?= e($sg['name']) ?>">
                <?php if (!empty($sg['cover_image'])): ?>
                  <img src="../assets/games/<?= e($sg['cover_image']) ?>" alt="<?= e($sg['name']) ?>">
                <?php else: ?>
                  <span class="game-slide-fallback">♫</span>
                <?php endif; ?>
              </a>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="game-slide">
              <span class="game-slide-fallback">♫</span>
            </div>
          <?php endif; ?>
        </div>

        <!-- Kontrol Panah & Titik Navigasi Slide -->
        <?php if (count($sliderGames) > 1): ?>
          <button type="button" class="slider-arrow prev" id="slider-prev" aria-label="Sebelumnya">‹</button>
          <button type="button" class="slider-arrow next" id="slider-next" aria-label="Berikutnya">›</button>
          <div class="slider-dots" id="slider-dots">
            <?php foreach ($sliderGames as $idx => $sg): ?>
              <button type="button" class="slider-dot <?= $idx === 0 ? 'active' : '' ?>" data-index="<?= $idx ?>" aria-label="Slide <?= $idx + 1 ?>"></button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </aside>
    </section>

    <!-- ====================================================================
         [BLOK 5] DAFTAR KARTU LAGU POPULER
         ==================================================================== -->
    <section class="content-section">
      <div class="section-heading">
        <div>
          <p class="eyebrow">PILIHAN KOMUNITAS</p>
          <h2>Lagu Populer</h2>
        </div>
        <a class="text-link" href="catalog.php">Lihat Semua →</a>
      </div>

      <div class="song-grid">
        <?php foreach ($popularSongs as $song): ?>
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
                <p class="muted"><?= e($song['game_name']) ?> · <?= (int)$song['bpm'] ?> BPM</p>
                <div class="tag-row">
                  <span class="tag bright"><?= e($song['difficulty']) ?></span>
                  <span class="tag"><?= e($song['artist']) ?></span>
                </div>
              </div>
            </a>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- ====================================================================
         [BLOK 6] DAFTAR KARTU ARTIKEL REVIEW TERBARU
         ==================================================================== -->
    <section class="content-section" style="margin-top:38px;">
      <div class="section-heading">
        <div>
          <p class="eyebrow">BACA &amp; REVIEW</p>
          <h2>Artikel Terbaru</h2>
        </div>
        <div class="carousel-controls">
          <a class="text-link" href="catalog.php">Jelajahi Lagu →</a>
        </div>
      </div>

      <div class="article-grid">
        <?php if ($latestArticles): ?>
          <?php foreach ($latestArticles as $art): ?>
            <article class="article-card">
              <a href="detail.php?id=<?= (int)$art['song_id'] ?>">
                <span class="article-type">REVIEW · <?= e(strtoupper($art['game_name'])) ?></span>
                <h3><?= e($art['title']) ?></h3>
                <p><?= e($art['summary']) ?></p>
                <time datetime="<?= e($art['created_at']) ?>"><?= date('d M Y', strtotime($art['created_at'])) ?></time>
              </a>
            </article>
          <?php endforeach; ?>
        <?php else: ?>
          <p class="muted">Belum ada artikel review yang dipublikasikan.</p>
        <?php endif; ?>
      </div>
    </section>
  </main>

  <!-- [BLOK 7] FOOTER TERPUSAT -->
  <?php require_once '../includes/footer.php'; ?>

  <!-- ======================================================================
       [BLOK 8] SCRIPT CAROUSEL / SLIDER OTOMATIS & MANUAL
       Mengatur perpindahan slide gambar game setiap 4 detik atau saat tombol
       panah / titik indikator diklik.
       ====================================================================== -->
  <script>
    (function () {
      const track = document.getElementById('game-slider-track');
      if (!track) return;
      const slides = track.children;
      const total = slides.length;
      if (total <= 1) return;

      const dots = document.querySelectorAll('#slider-dots .slider-dot');
      const btnPrev = document.getElementById('slider-prev');
      const btnNext = document.getElementById('slider-next');
      let current = 0;
      let timer;

      function goTo(index) {
        current = (index + total) % total;
        track.style.transform = 'translateX(-' + (current * 100) + '%)';
        dots.forEach((d, i) => d.classList.toggle('active', i === current));
      }

      function startAuto() {
        clearInterval(timer);
        timer = setInterval(() => goTo(current + 1), 4000);
      }

      if (btnPrev) btnPrev.addEventListener('click', () => { goTo(current - 1); startAuto(); });
      if (btnNext) btnNext.addEventListener('click', () => { goTo(current + 1); startAuto(); });
      dots.forEach((dot) => {
        dot.addEventListener('click', () => {
          goTo(parseInt(dot.getAttribute('data-index'), 10));
          startAuto();
        });
      });

      startAuto();
    })();
  </script>
</body>
</html>
