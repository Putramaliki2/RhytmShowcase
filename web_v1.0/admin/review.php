<?php
/* ==========================================================================
   [BLOK 1] PROTEKSI ADMIN & PENGAMBILAN DATA REVIEW SAAT MODE EDIT
   ========================================================================== */
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit;
}

$reviewId = isset($_GET['id']) && ctype_digit($_GET['id']) ? (int)$_GET['id'] : 0;
$review   = null;
$error    = '';

if ($reviewId > 0) {
    $stmt = $pdo->prepare("
        SELECT r.*, s.cover_image 
        FROM reviews r 
        LEFT JOIN songs s ON r.song_id = s.id 
        WHERE r.id = ?
    ");
    $stmt->execute([$reviewId]);
    $review = $stmt->fetch();
}

/* ==========================================================================
   [BLOK 2] PROSES SIMPAN / EDIT ARTIKEL REVIEW & UPLOAD COVER LAGU (POST)
   Memvalidasi input form, menangani upload/hapus gambar cover lagu, lalu
   menyimpan atau memperbarui record pada tabel reviews.
   ========================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postId   = isset($_POST['id']) && ctype_digit($_POST['id']) ? (int)$_POST['id'] : 0;
    $songId   = (int)($_POST['song_id'] ?? 0);
    $title    = trim($_POST['title'] ?? '');
    $summary  = trim($_POST['summary'] ?? '');
    $body     = trim($_POST['body'] ?? '');
    $pros     = trim($_POST['pros'] ?? '');
    $cons     = trim($_POST['cons'] ?? '');
    $videoUrl = trim($_POST['video_url'] ?? '');
    $status   = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';

    if ($songId <= 0 || strlen($title) < 3 || strlen($body) < 10) {
        $error = 'Judul (min 3 karakter), lagu, dan isi artikel (min 10 karakter) wajib diisi.';
    } else {
        if ($summary === '') {
            $summary = mb_strimwidth($body, 0, 150, '...');
        }

        // Proses upload atau penghapusan cover lagu
        $stmtOld = $pdo->prepare("SELECT cover_image FROM songs WHERE id = ?");
        $stmtOld->execute([$songId]);
        $oldCover     = $stmtOld->fetchColumn();
        $coverImage   = $oldCover;
        $coverChanged = false;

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
                    if ($oldCover && file_exists($uploadDir . $oldCover)) {
                        @unlink($uploadDir . $oldCover);
                    }
                    $coverImage   = $fileName;
                    $coverChanged = true;
                }
            }
        }

        if (isset($_POST['remove_cover']) && $coverImage) {
            $uploadDir = '../assets/covers/';
            if (file_exists($uploadDir . $coverImage)) {
                @unlink($uploadDir . $coverImage);
            }
            $coverImage   = null;
            $coverChanged = true;
        }

        if ($coverChanged) {
            $updSong = $pdo->prepare("UPDATE songs SET cover_image = ? WHERE id = ?");
            $updSong->execute([$coverImage, $songId]);
        }

        // Simpan atau perbarui data review
        if ($postId > 0) {
            $upd = $pdo->prepare("
                UPDATE reviews 
                SET song_id = ?, title = ?, summary = ?, body = ?, pros = ?, cons = ?, video_url = ?, status = ? 
                WHERE id = ?
            ");
            $upd->execute([$songId, $title, $summary, $body, $pros, $cons, $videoUrl, $status, $postId]);
        } else {
            $ins = $pdo->prepare("
                INSERT INTO reviews (song_id, admin_id, title, summary, body, pros, cons, video_url, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $ins->execute([$songId, $_SESSION['user_id'], $title, $summary, $body, $pros, $cons, $videoUrl, $status]);
        }

        header("Location: dashboard.php?saved=1");
        exit;
    }
}

/* ==========================================================================
   [BLOK 3] PENGAMBILAN DAFTAR LAGU UNTUK DROPDOWN PILIHAN
   ========================================================================== */
$songs = $pdo->query("
    SELECT s.id, s.title, g.name AS game_name 
    FROM songs s 
    JOIN games g ON s.game_id = g.id 
    ORDER BY g.name ASC, s.title ASC
")->fetchAll();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $review ? 'Edit Review' : 'Tulis Review' ?> — RhythmShowcase Admin</title>
  <link rel="stylesheet" href="../assets/base.css?v=3">
  <link rel="stylesheet" href="../assets/admin.css?v=3">
</head>
<body class="admin-page">
  <!-- [BLOK 4] TOPBAR & SIDEBAR NAVIGASI ADMIN -->
  <header class="admin-topbar">
    <a class="brand" href="../user/index.php"><span class="brand-mark">♫</span> RhythmShowcase</a>
    <div class="admin-breadcrumb">Admin <span>/</span> Review Lagu</div>
    <a class="avatar" href="dashboard.php" aria-label="Profil admin">A</a>
  </header>

  <aside class="admin-sidebar">
    <p class="eyebrow">ADMIN PANEL</p>
    <nav aria-label="Navigasi admin">
      <a href="dashboard.php"><span>▦</span> Dashboard</a>
      <a class="selected" href="review.php"><span>♫</span> Review Lagu</a>
      <a href="games.php"><span>◈</span> Game &amp; Lagu</a>
    </nav>
    <div class="admin-user"><span class="avatar">A</span><div><strong><?= e($_SESSION['user_name']) ?></strong><small>Administrator</small></div></div>
    <a class="logout-link" href="logout-warning.php">↪ <span>Logout</span></a>
  </aside>

  <!-- ======================================================================
       [BLOK 5] FORM UTAMA EDITOR REVIEW LAGU
       ====================================================================== -->
  <main class="admin-content">
    <form id="admin-review-form" action="review.php<?= $reviewId ? '?id=' . $reviewId : '' ?>" method="post" enctype="multipart/form-data">
      <input type="hidden" name="id" value="<?= $review ? (int)$review['id'] : '' ?>">

      <div class="admin-heading">
        <div>
          <h1><?= $review ? 'Edit Review Lagu' : 'Tambah Review Baru' ?></h1>
          <p class="muted">Tulis artikel review lagu untuk ditampilkan di RhythmShowcase.</p>
        </div>
        <div class="button-row">
          <button class="button button-secondary" type="submit" name="status" value="draft">Simpan Draft</button>
          <?php if ($review && $review['status'] === 'published'): ?>
            <button class="button button-primary" type="submit" name="status" value="published">Simpan Perubahan</button>
          <?php else: ?>
            <button class="button button-primary" type="submit" name="status" value="published">Publikasikan →</button>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($error): ?>
        <div class="warning-note" style="margin-bottom:14px;"><strong>Perhatian:</strong> <?= e($error) ?></div>
      <?php endif; ?>

      <div class="review-editor">
        <!-- Kolom Kiri: Form Input Konten & Upload Cover -->
        <section class="editor-main info-card">
          <h2>Informasi Review</h2>

          <label for="review-title">Judul Artikel</label>
          <input id="review-title" name="title" value="<?= e($review['title'] ?? '') ?>" minlength="3" maxlength="140" placeholder="Contoh: Review: Hatsune Miku Dance" required>

          <label for="origin-game">Pilih Lagu</label>
          <select id="origin-game" name="song_id" required>
            <option value="">-- Pilih Lagu --</option>
            <?php foreach ($songs as $s): ?>
              <option value="<?= (int)$s['id'] ?>" <?= ($review && $review['song_id'] == $s['id']) ? 'selected' : '' ?>>
                [<?= e($s['game_name']) ?>] <?= e($s['title']) ?>
              </option>
            <?php endforeach; ?>
          </select>

          <label for="cover-upload">Gambar Cover Lagu (JPG / PNG / WEBP)</label>
          <div class="upload-box" style="display:flex; align-items:center; gap:14px;">
            <?php if (!empty($review['cover_image'])): ?>
              <img src="../assets/covers/<?= e($review['cover_image']) ?>" alt="Cover saat ini" style="width:62px; height:62px; object-fit:cover; border-radius:6px; border:1px solid #2b4761; flex-shrink:0;">
            <?php else: ?>
              <span class="upload-icon" style="font-size:26px;">♫</span>
            <?php endif; ?>

            <div style="flex:1; min-width:0;">
              <strong style="display:block; margin-bottom:4px;">
                <?= !empty($review['cover_image']) ? 'Ganti Gambar Cover' : 'Upload Gambar Cover (Opsional)' ?>
              </strong>
              <input id="cover-upload" name="cover_image" type="file" accept="image/jpeg,image/png,image/webp" style="width:100%; padding:4px; font-size:9px;">
              <?php if (!empty($review['cover_image'])): ?>
                <label style="display:inline-flex; align-items:center; gap:6px; margin-top:6px; color:var(--red); font-size:9px; cursor:pointer;">
                  <input type="checkbox" name="remove_cover" value="1" style="width:auto; height:auto;"> Hapus cover &amp; kembali ke warna gradasi
                </label>
              <?php endif; ?>
            </div>
          </div>

          <label for="review-summary">Ringkasan Singkat</label>
          <input id="review-summary" name="summary" value="<?= e($review['summary'] ?? '') ?>" maxlength="300" placeholder="Ringkasan 1-2 kalimat untuk kartu artikel">

          <label for="video-url">URL Video YouTube (opsional)</label>
          <input id="video-url" name="video_url" type="url" value="<?= e($review['video_url'] ?? '') ?>" placeholder="https://youtu.be/xxxxxxxxxxx">

          <label for="article-body">Isi Artikel</label>
          <textarea id="article-body" name="body" rows="9" minlength="10" maxlength="8000" placeholder="Tuliskan ulasan lengkap lagu dan chart-nya..." required><?= e($review['body'] ?? '') ?></textarea>

          <div class="form-grid">
            <div>
              <label for="pros">Kelebihan (satu poin per baris)</label>
              <textarea id="pros" name="pros" rows="4" placeholder="Beat synergy kuat&#10;Melodi energik"><?= e($review['pros'] ?? '') ?></textarea>
            </div>
            <div>
              <label for="cons">Kekurangan (satu poin per baris)</label>
              <textarea id="cons" name="cons" rows="4" placeholder="Difficulty spike di bridge&#10;Pattern cepat"><?= e($review['cons'] ?? '') ?></textarea>
            </div>
          </div>
        </section>

        <!-- Kolom Kanan: Info Status & Panduan Embed YouTube -->
        <aside class="editor-aside">
          <section class="info-card">
            <h2>Status Publikasi</h2>
            <p class="muted">Saat ini: <strong><?= $review ? strtoupper(e($review['status'])) : 'BARU' ?></strong></p>
            <hr>
            <h3>Tips Penulisan</h3>
            <p class="muted">Review berstatus <strong>Published</strong> akan langsung muncul di Beranda dan halaman Detail lagu terkait.</p>
          </section>
          <section class="info-card">
            <h2>Tentang Embed YouTube</h2>
            <span class="youtube-mark">▶</span>
            <ol class="muted">
              <li>Tempel URL video gameplay YouTube.</li>
              <li>Video preview akan langsung tampil di halaman detail lagu.</li>
            </ol>
          </section>
        </aside>
      </div>
    </form>
  </main>

  <!-- ======================================================================
       [BLOK 6] MODAL KONFIRMASI SAAT MENINGGALKAN HALAMAN SEBELUM SIMPAN
       ====================================================================== -->
  <div id="leave-warning-modal" class="leave-overlay" role="dialog" aria-modal="true" aria-labelledby="leave-modal-title">
    <div class="warning-modal">
      <div class="warning-icon">!</div>
      <div class="warning-label">PERUBAHAN BELUM DISIMPAN</div>
      <h1 id="leave-modal-title">Lanjutkan mengedit review ini?</h1>
      <p class="muted">Kamu memiliki perubahan pada form review yang belum disimpan. Jika berpindah halaman sekarang, perubahan tersebut akan hilang.</p>
      <div class="button-row">
        <button type="button" id="btn-stay-edit" class="button button-primary">Lanjutkan Edit</button>
        <a id="btn-confirm-leave" href="#" class="button button-warning">Tinggalkan Halaman</a>
      </div>
    </div>
  </div>

  <!-- ======================================================================
       [BLOK 7] SCRIPT DETEKSI PERUBAHAN FORM (DIRTY CHECK & MODAL OVERLAY)
       Mencegah kehilangan data jika admin berpindah halaman sebelum menekan
       tombol simpan.
       ====================================================================== -->
  <script>
    (function () {
      const form = document.getElementById('admin-review-form');
      const modal = document.getElementById('leave-warning-modal');
      const btnStay = document.getElementById('btn-stay-edit');
      const btnLeave = document.getElementById('btn-confirm-leave');
      let isDirty = false;
      let isSubmitting = false;

      form.addEventListener('input', () => { isDirty = true; });
      form.addEventListener('change', () => { isDirty = true; });
      form.addEventListener('submit', () => { isSubmitting = true; });

      document.querySelectorAll('a[href]').forEach((link) => {
        if (link.id === 'btn-confirm-leave') return;
        link.addEventListener('click', (e) => {
          const href = link.getAttribute('href');
          if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;

          if (isDirty && !isSubmitting) {
            e.preventDefault();
            btnLeave.setAttribute('href', link.href);
            modal.classList.add('open');
          }
        });
      });

      btnStay.addEventListener('click', () => {
        modal.classList.remove('open');
      });

      window.addEventListener('beforeunload', (e) => {
        if (isDirty && !isSubmitting) {
          e.preventDefault();
          e.returnValue = '';
        }
      });
    })();
  </script>
</body>
</html>
