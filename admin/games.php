<?php
/* ==========================================================================
   [BLOK 1] PROTEKSI ADMIN & INISIALISASI KOLOM COVER GAME
   ========================================================================== */
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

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
   ========================================================================== */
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
   [BLOK 3] PEMROSESAN FORM (POST): GAME, LAGU, & HAPUS LAGU
   ========================================================================== */
// Tambah Game Baru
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

// Tambah Lagu Baru (wajib upload cover_image)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_song'])) {
    $gameId     = (int)($_POST['game_id'] ?? 0);
    $title      = trim($_POST['title'] ?? '');
    $artist     = trim($_POST['artist'] ?? '');
    $bpm        = (int)($_POST['bpm'] ?? 120);
    $duration   = trim($_POST['duration'] ?? '2:00');
    $difficulty = trim($_POST['difficulty'] ?? 'Normal');
    $pattern    = trim($_POST['pattern_count'] ?? '');
    $coverTheme = 'cover-cyan';
    $coverImage = null;

    if ($gameId <= 0 || strlen($title) < 2 || strlen($artist) < 2) {
        $error = 'Game, judul lagu, dan komposer wajib diisi.';
    } elseif (empty($_FILES['cover_image']['name']) || $_FILES['cover_image']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Gambar cover lagu wajib diunggah.';
    } else {
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExt, true)) {
            $error = 'Format gambar cover lagu harus JPG, PNG, atau WEBP.';
        } else {
            $uploadDir = '../assets/covers/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $fileName = 'cover_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
            if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $uploadDir . $fileName)) {
                $coverImage = $fileName;

                $stmt = $pdo->prepare("
                    INSERT INTO songs (game_id, title, artist, bpm, duration, difficulty, pattern_count, cover_theme, cover_image) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$gameId, $title, $artist, $bpm, $duration, $difficulty, $pattern, $coverTheme, $coverImage]);
                $msg = 'Lagu baru berhasil ditambahkan ke katalog.';
            } else {
                $error = 'Gagal mengunggah gambar cover lagu. Periksa izin folder assets/covers/.';
            }
        }
    }
}

// Hapus Lagu dari Katalog
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_song'])) {
    $songId = (int)($_POST['song_id'] ?? 0);
    if ($songId > 0) {
        $stmtCover = $pdo->prepare("SELECT cover_image FROM songs WHERE id = ?");
        $stmtCover->execute([$songId]);
        $songCover = $stmtCover->fetchColumn();

        if ($songCover && file_exists('../assets/covers/' . $songCover)) {
            @unlink('../assets/covers/' . $songCover);
        }

        $del = $pdo->prepare("DELETE FROM songs WHERE id = ?");
        $del->execute([$songId]);
        $msg = 'Lagu berhasil dihapus dari katalog.';
    }
}

/* ==========================================================================
   [BLOK 4] PENGAMBILAN DAFTAR GAME & DAFTAR SELURUH LAGU
   ========================================================================== */
$games = $pdo->query("
    SELECT g.*, (SELECT COUNT(*) FROM songs s WHERE s.game_id = g.id) AS total_songs 
    FROM games g 
    ORDER BY g.name ASC
")->fetchAll();

$songs = $pdo->query("
    SELECT s.*, g.name AS game_name 
    FROM songs s 
    JOIN games g ON s.game_id = g.id 
    ORDER BY s.id DESC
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
  <style>
    @keyframes fadeInModal {
      from { opacity: 0; transform: scale(0.95); }
      to { opacity: 1; transform: scale(1); }
    }
  </style>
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
    </nav>
    <div class="admin-user"><span class="avatar">A</span><div><strong><?= e($_SESSION['user_name']) ?></strong><small>Administrator</small></div></div>
    <a class="logout-link" href="logout-warning.php">↪ <span>Logout</span></a>
  </aside>

  <main class="admin-content">
    <div class="admin-heading">
      <div>
        <h1>Manajemen Game &amp; Lagu</h1>
        <p class="muted">Tambahkan kategori rhythm game, upload logo/banner game untuk slider Home, dan kelola daftar lagu.</p>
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
            <input 
              id="song-duration" 
              name="duration" 
              type="text" 
              inputmode="numeric" 
              pattern="^[0-9]{1,2}:[0-5][0-9]$" 
              minlength="4"
              maxlength="4"
              placeholder="Contoh: 2:15"
              oninput="formatExactDuration(this)"
              style="width:100%; height:34px; padding:0 10px;"
              required
              >
          </div>
        </div>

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

        <div style="margin-top:10px;">
          <label for="song-cover" style="display:block; font-size:10px; margin-bottom:4px;">Gambar Cover Lagu (Wajib — JPG/PNG/WEBP)</label>
          <input id="song-cover" name="cover_image" type="file" accept="image/jpeg,image/png,image/webp" required style="width:100%; padding:5px; font-size:10px;">
        </div>

        <button class="button button-primary" type="submit" name="save_song" style="margin-top:14px;">Simpan Lagu</button>
      </form>
    </div>

    <!-- ====================================================================
         [BLOK 8] TABEL DAFTAR LAGU TERDAFTAR (CEK & HAPUS LAGU)
         ==================================================================== -->
    <section class="info-card" style="margin-top:22px; padding:14px;">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <div>
          <h2 style="font-size:13px; margin:0;">Daftar Lagu Terdaftar (<?= count($songs) ?>)</h2>
          <p class="muted" style="font-size:10px; margin-top:2px;">Cek seluruh lagu yang sudah masuk ke katalog atau hapus jika tidak diperlukan.</p>
        </div>
      </div>

      <div style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse; font-size:11px; text-align:left;">
          <thead>
            <tr style="border-bottom:1px solid #203952; color:#91a5b9;">
              <th style="padding:8px;">Cover</th>
              <th style="padding:8px;">Judul Lagu &amp; Artis</th>
              <th style="padding:8px;">Game</th>
              <th style="padding:8px;">BPM / Durasi</th>
              <th style="padding:8px;">Kesulitan</th>
              <th style="padding:8px; text-align:right;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($songs): ?>
              <?php foreach ($songs as $s): ?>
                <tr style="border-bottom:1px solid #162b40;">
                  <td style="padding:8px;">
                    <?php if (!empty($s['cover_image'])): ?>
                      <img src="../assets/covers/<?= e($s['cover_image']) ?>" alt="<?= e($s['title']) ?>" style="width:40px; height:40px; object-fit:cover; border-radius:6px; border:1px solid #2b4761;">
                    <?php else: ?>
                      <span class="table-icon" style="width:40px; height:40px;">♫</span>
                    <?php endif; ?>
                  </td>
                  <td style="padding:8px;">
                    <strong style="display:block; color:#eef5fc;"><?= e($s['title']) ?></strong>
                    <span class="muted" style="font-size:10px;"><?= e($s['artist']) ?></span>
                  </td>
                  <td style="padding:8px;"><span class="tag"><?= e($s['game_name']) ?></span></td>
                  <td style="padding:8px;"><?= (int)$s['bpm'] ?> BPM · <?= e($s['duration']) ?></td>
                  <td style="padding:8px;"><span class="tag bright"><?= e($s['difficulty']) ?></span></td>
                  <td style="padding:8px; text-align:right; white-space:nowrap;">
                    <a class="button button-secondary" href="../user/detail.php?id=<?= (int)$s['id'] ?>" target="_blank" style="min-height:26px; padding:0 10px; font-size:9px;">Detail</a>
                    <button 
                      type="button" 
                      class="button button-warning" 
                      onclick="openDeleteModal(<?= (int)$s['id'] ?>, '<?= e(addslashes($s['title'])) ?>', '<?= e(addslashes($s['artist'])) ?>')"
                      style="min-height:26px; padding:0 10px; font-size:9px; cursor:pointer;">
                      Hapus
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="6" class="muted" style="padding:14px; text-align:center;">Belum ada lagu yang terdaftar.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>

  <!-- ======================================================================
       [BLOK 9] MODAL KONFIRMASI HAPUS LAGU (CUSTOM WARNING DIALOG)
       ====================================================================== -->
  <div id="delete-song-modal" style="display:none; position:fixed; inset:0; z-index:999; background:rgba(4, 12, 22, 0.78); backdrop-filter:blur(4px); align-items:center; justify-content:center; padding:16px;">
    <div style="width:100%; max-width:400px; background:#0f2136; border:1px solid #f26a73; border-radius:12px; padding:20px; box-shadow:0 20px 40px rgba(0,0,0,0.55); animation:fadeInModal 0.18s ease;">
      <div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;">
        <span style="width:32px; height:32px; border-radius:8px; background:rgba(242,106,115,0.16); border:1px solid rgba(242,106,115,0.45); color:#f26a73; display:grid; place-items:center; font-weight:700; font-size:15px;">!</span>
        <div>
          <p style="margin:0; font-size:10px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:#f26a73;">PERINGATAN PENGHAPUSAN</p>
          <h3 style="margin:2px 0 0; font-size:14px; color:#eef5fc;">Hapus Lagu dari Katalog?</h3>
        </div>
      </div>

      <p style="font-size:11px; line-height:1.55; color:#91a5b9; margin:10px 0 14px;">
        Anda akan menghapus lagu <strong id="modal-song-title" style="color:#eef5fc;"></strong> (<span id="modal-song-artist"></span>).<br>
        Tindakan ini <strong style="color:#f26a73;">tidak dapat dibatalkan</strong> dan file cover lagu juga akan dihapus permanen.
      </p>

      <form action="games.php" method="post" style="display:flex; justify-content:flex-end; gap:8px;">
        <input type="hidden" name="song_id" id="modal-song-id" value="">
        <button type="button" onclick="closeDeleteModal()" class="button button-secondary" style="min-height:32px; padding:0 14px; font-size:10px; cursor:pointer;">
          Batal
        </button>
        <button type="submit" name="delete_song" class="button button-warning" style="min-height:32px; padding:0 14px; font-size:10px; background:#f26a73; color:#071321; border-color:#f26a73; font-weight:700; cursor:pointer;">
          Ya, Hapus Permanen
        </button>
      </form>
    </div>
  </div>

  <script>
    const deleteModal = document.getElementById('delete-song-modal');
    const modalSongId = document.getElementById('modal-song-id');
    const modalSongTitle = document.getElementById('modal-song-title');
    const modalSongArtist = document.getElementById('modal-song-artist');

    function openDeleteModal(id, title, artist) {
      modalSongId.value = id;
      modalSongTitle.textContent = title;
      modalSongArtist.textContent = artist;
      deleteModal.style.display = 'flex';
    }

    function closeDeleteModal() {
      deleteModal.style.display = 'none';
    }

    deleteModal.addEventListener('click', function (e) {
      if (e.target === deleteModal) {
        closeDeleteModal();
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && deleteModal.style.display === 'flex') {
        closeDeleteModal();
      }
    });
  </script>
</body>
</html>
