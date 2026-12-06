<?php
/* ==========================================================================
   [BLOK 1] PROTEKSI ADMIN & INISIALISASI KOLOM COVER GAME
   ========================================================================== */
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit;
}

// Pastikan kolom cover_image tersedia di tabel games
$colCheck = $pdo->query("SHOW COLUMNS FROM games LIKE 'cover_image'")->fetch();
if (!$colCheck) {
    $pdo->exec("ALTER TABLE games ADD COLUMN cover_image VARCHAR(255) NULL");
}

$msg   = '';
$error = '';

/* ==========================================================================
   [BLOK 2] FUNGSI HELPER UPLOAD GAMBAR COVER / LOGO GAME
   Memvalidasi ekstensi JPG/PNG/WEBP, menyimpan file ke ../assets/games/, dan
   menghapus file lama jika diperbarui.
   ========================================================================== */
// Helper upload gambar game
function uploadGameCover(array $file, ?string $oldFile = null): ?string {
    if (empty($file['name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return $oldFile;
    }
    $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        return $oldFile;
    }
    $uploadDir = '../assets/games/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    $fileName = 'game_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], $uploadDir . $fileName)) {
        if ($oldFile && file_exists($uploadDir . $oldFile)) {
            @unlink($uploadDir . $oldFile);
        }
        return $fileName;
    }
    return $oldFile;
}

/* ==========================================================================
   [BLOK 3] PEMROSESAN FORM (POST): TAMBAH GAME, UPDATE COVER, & TAMBAH LAGU
   ========================================================================== */
// Tambah Game Baru (tanpa deskripsi, langsung nama & cover/logo game)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_game'])) {
    $gameName = trim($_POST['game_name'] ?? '');

    if (strlen($gameName) < 2) {
        $error = 'Nama game minimal 2 karakter.';
    } else {
        $gameCover = !empty($_FILES['game_cover']) ? uploadGameCover($_FILES['game_cover']) : null;
        $stmt = $pdo->prepare("INSERT INTO games (name, cover_image) VALUES (?, ?)");
        $stmt->execute([$gameName, $gameCover]);
        $msg = 'Game baru berhasil ditambahkan.';
    }
}

// Update Cover/Logo Game yang Sudah Ada
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_game_cover'])) {
    $gId = (int)($_POST['game_id'] ?? 0);
    if ($gId > 0) {
        $stmtOld = $pdo->prepare("SELECT cover_image FROM games WHERE id = ?");
        $stmtOld->execute([$gId]);
        $oldCover = $stmtOld->fetchColumn() ?: null;

        if (!empty($_POST['remove_game_cover']) && $oldCover) {
            $path = '../assets/games/' . $oldCover;
            if (file_exists($path)) {
                @unlink($path);
            }
            $upd = $pdo->prepare("UPDATE games SET cover_image = NULL WHERE id = ?");
            $upd->execute([$gId]);
            $msg = 'Cover/logo game berhasil dihapus.';
        } elseif (!empty($_FILES['game_cover']['name'])) {
            $newCover = uploadGameCover($_FILES['game_cover'], $oldCover);
            $upd = $pdo->prepare("UPDATE games SET cover_image = ? WHERE id = ?");
            $upd->execute([$newCover, $gId]);
            $msg = 'Cover/logo game berhasil diperbarui.';
        }
    }
}

// Tambah Lagu Baru (termasuk upload cover_image)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_song'])) {
    $gameId     = (int)($_POST['game_id'] ?? 0);
    $title      = trim($_POST['title'] ?? '');
    $artist     = trim($_POST['artist'] ?? '');
    $bpm        = (int)($_POST['bpm'] ?? 120);
    $duration   = trim($_POST['duration'] ?? '2:00');
    $difficulty = trim($_POST['difficulty'] ?? 'Normal');
    $pattern    = trim($_POST['pattern_count'] ?? '');
    $coverTheme = trim($_POST['cover_theme'] ?? 'cover-blue');
    $coverImage = null;

    if ($gameId <= 0 || strlen($title) < 2 || strlen($artist) < 2) {
        $error = 'Game, judul lagu, dan komposer wajib diisi.';
    } else {
        if (!empty($_FILES['cover_image']['name']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
            $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
            $ext = strtolower(pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION));

            if (in_array($ext, $allowedExt, true)) {
                $uploadDir = '../assets/covers/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $fileName = 'cover_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
                if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $uploadDir . $fileName)) {
                    $coverImage = $fileName;
                }
            }
        }

        $stmt = $pdo->prepare("
            INSERT INTO songs (game_id, title, artist, bpm, duration, difficulty, pattern_count, cover_theme, cover_image) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$gameId, $title, $artist, $bpm, $duration, $difficulty, $pattern, $coverTheme, $coverImage]);
        $msg = 'Lagu baru berhasil ditambahkan ke katalog.';
    }
}

/* ==========================================================================
   [BLOK 4] PENGAMBILAN DAFTAR GAME & TOTAL LAGU PER GAME
   ========================================================================== */
$games = $pdo->query("
    SELECT g.*, (SELECT COUNT(*) FROM songs s WHERE s.game_id = g.id) AS total_songs 
    FROM games g 
    ORDER BY g.name ASC
")->fetchAll();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Game &amp; Lagu — RhythmShowcase Admin</title>
  <link rel="stylesheet" href="../assets/base.css?v=3">
  <link rel="stylesheet" href="../assets/admin.css?v=3">
</head>
<body class="admin-page">
  <!-- [BLOK 5] TOPBAR & SIDEBAR NAVIGASI ADMIN -->
  <header class="admin-topbar">
    <a class="brand" href="../user/index.php"><span class="brand-mark">♫</span> RhythmShowcase</a>
    <div class="admin-breadcrumb">Admin <span>/</span> Game &amp; Lagu</div>
    <a class="avatar" href="dashboard.php" aria-label="Profil admin">A</a>
  </header>

  <aside class="admin-sidebar">
    <p class="eyebrow">ADMIN PANEL</p>
    <nav aria-label="Navigasi admin">
      <a href="dashboard.php"><span>▦</span> Dashboard</a>
      <a href="review.php"><span>♫</span> Review Lagu</a>
      <a class="selected" href="games.php"><span>◈</span> Game &amp; Lagu</a>
      <a href="settings.php"><span>⚙</span> Pengaturan</a>
    </nav>
    <div class="admin-user"><span class="avatar">A</span><div><strong><?= e($_SESSION['user_name']) ?></strong><small>Administrator</small></div></div>
    <a class="logout-link" href="logout-warning.php">↪ <span>Logout</span></a>
  </aside>

  <main class="admin-content">
    <div class="admin-heading">
      <div>
        <h1>Manajemen Game &amp; Lagu</h1>
        <p class="muted">Tambahkan kategori rhythm game, upload logo/banner game untuk slider Home, dan daftarkan lagu.</p>
      </div>
    </div>

    <?php if ($msg): ?>
      <div class="warning-note" style="margin-bottom:14px;"><strong>Berhasil:</strong> <?= e($msg) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="warning-note" style="margin-bottom:14px;"><strong>Perhatian:</strong> <?= e($error) ?></div>
    <?php endif; ?>

    <!-- ====================================================================
         [BLOK 6] KARTU DAFTAR GAME & PENGATURAN COVER SLIDER
         ==================================================================== -->
    <section class="game-admin-grid" aria-label="Daftar game">
      <?php foreach ($games as $g): ?>
        <div class="game-admin-card" style="grid-template-columns: 54px minmax(0, 1fr) auto; align-items:start;">
          <?php if (!empty($g['cover_image'])): ?>
            <img src="../assets/games/<?= e($g['cover_image']) ?>" alt="<?= e($g['name']) ?>" style="width:54px; height:54px; object-fit:cover; border-radius:6px; border:1px solid #2b4761;">
          <?php else: ?>
            <span class="table-icon" style="width:54px; height:54px;">◈</span>
          <?php endif; ?>

          <div>
            <h2 style="margin-bottom:6px;"><?= e($g['name']) ?></h2>
            <span class="tag bright"><?= (int)$g['total_songs'] ?> Lagu</span>

            <form action="games.php" method="post" enctype="multipart/form-data" style="margin-top:8px; display:flex; flex-wrap:wrap; align-items:center; gap:6px;">
              <input type="hidden" name="game_id" value="<?= (int)$g['id'] ?>">
              <input type="file" name="game_cover" accept="image/jpeg,image/png,image/webp" style="width:155px; padding:2px; font-size:8px;">
              <button class="button button-secondary" type="submit" name="update_game_cover" style="min-height:24px; padding:0 8px; font-size:8px;">Upload Cover</button>
              <?php if (!empty($g['cover_image'])): ?>
                <button class="button button-warning" type="submit" name="update_game_cover" value="1" onclick="this.form.remove_game_cover.value='1'" style="min-height:24px; padding:0 8px; font-size:8px;">Hapus</button>
                <input type="hidden" name="remove_game_cover" value="">
              <?php endif; ?>
            </form>
          </div>

          <a class="button button-secondary" href="../user/catalog.php?game=<?= (int)$g['id'] ?>" target="_blank">Lihat</a>
        </div>
      <?php endforeach; ?>
    </section>

    <!-- ====================================================================
         [BLOK 7] FORM TAMBAH GAME BARU & FORM TAMBAH LAGU BARU
         ==================================================================== -->
    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap:14px; margin-top:22px;">
      <!-- Form Tambah Game -->
      <form class="info-card" action="games.php" method="post" enctype="multipart/form-data" style="padding:14px;">
        <h2 style="font-size:12px; margin-bottom:8px;">Tambah Game Baru</h2>

        <label for="game-name" style="display:block; font-size:10px; margin-bottom:4px;">Nama Game</label>
        <input id="game-name" name="game_name" type="text" placeholder="Contoh: Project Sekai" required style="width:100%; height:34px; padding:0 10px; margin-bottom:10px;">

        <label for="game-cover" style="display:block; font-size:10px; margin-bottom:4px;">Logo / Cover Game (Tampil di Slider Home — JPG/PNG/WEBP)</label>
        <input id="game-cover" name="game_cover" type="file" accept="image/jpeg,image/png,image/webp" style="width:100%; padding:5px; font-size:10px; margin-bottom:14px;">

        <button class="button button-primary" type="submit" name="save_game">Simpan Game</button>
      </form>

      <!-- Form Tambah Lagu -->
      <form class="info-card" id="form-lagu" action="games.php" method="post" enctype="multipart/form-data" style="padding:14px;">
        <h2 style="font-size:12px; margin-bottom:8px;">Tambah Lagu Baru</h2>

        <label for="song-game" style="display:block; font-size:10px; margin-bottom:4px;">Game Origin</label>
        <select id="song-game" name="game_id" required style="width:100%; height:34px; padding:0 10px; margin-bottom:10px;">
          <option value="">-- Pilih Game --</option>
          <?php foreach ($games as $g): ?>
            <option value="<?= (int)$g['id'] ?>"><?= e($g['name']) ?></option>
          <?php endforeach; ?>
        </select>

        <div class="form-grid" style="margin-bottom:10px;">
          <div>
            <label for="song-title" style="display:block; font-size:10px; margin-bottom:4px;">Judul Lagu</label>
            <input id="song-title" name="title" type="text" placeholder="Contoh: Hatsune Miku Dance" required style="width:100%; height:34px; padding:0 10px;">
          </div>
          <div>
            <label for="song-artist" style="display:block; font-size:10px; margin-bottom:4px;">Komposer / Artis</label>
            <input id="song-artist" name="artist" type="text" placeholder="Contoh: sasakure.UK" required style="width:100%; height:34px; padding:0 10px;">
          </div>
        </div>

        <div class="form-grid" style="margin-bottom:10px;">
          <div>
            <label for="song-bpm" style="display:block; font-size:10px; margin-bottom:4px;">BPM</label>
            <input id="song-bpm" name="bpm" type="number" value="180" min="40" max="500" style="width:100%; height:34px; padding:0 10px;">
          </div>
          <div>
            <label for="song-duration" style="display:block; font-size:10px; margin-bottom:4px;">Durasi</label>
            <input id="song-duration" name="duration" type="text" value="2:15" placeholder="2:15" style="width:100%; height:34px; padding:0 10px;">
          </div>
        </div>

        <div class="form-grid">
          <div>
            <label for="song-diff" style="display:block; font-size:10px; margin-bottom:4px;">Kesulitan</label>
            <select id="song-diff" name="difficulty" style="width:100%; height:34px; padding:0 10px;">
              <option value="Pemula">Pemula</option>
              <option value="Normal">Normal</option>
              <option value="Hard">Hard</option>
              <option value="Veteran">Veteran</option>
              <option value="Master">Master</option>
            </select>
          </div>
          <div>
            <label for="song-theme" style="display:block; font-size:10px; margin-bottom:4px;">Warna Kartu</label>
            <select id="song-theme" name="cover_theme" style="width:100%; height:34px; padding:0 10px;">
              <option value="cover-pink">Pink</option>
              <option value="cover-violet">Violet</option>
              <option value="cover-blue">Blue</option>
              <option value="cover-cyan">Cyan</option>
              <option value="cover-gold">Gold</option>
              <option value="cover-green">Green</option>
            </select>
          </div>
        </div>

        <div style="margin-top:10px;">
          <label for="song-cover" style="display:block; font-size:10px; margin-bottom:4px;">Gambar Cover Lagu (Opsional — JPG/PNG/WEBP)</label>
          <input id="song-cover" name="cover_image" type="file" accept="image/jpeg,image/png,image/webp" style="width:100%; padding:5px; font-size:10px;">
        </div>

        <button class="button button-primary" type="submit" name="save_song" style="margin-top:14px;">Simpan Lagu</button>
      </form>
    </div>
  </main>
</body>
</html>
