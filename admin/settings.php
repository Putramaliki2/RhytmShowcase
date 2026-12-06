<?php
/* ==========================================================================
   [BLOK 1] PROTEKSI ADMIN & INISIALISASI TABEL SETTINGS
   ========================================================================== */
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit;
}

$msg = '';

$pdo->exec("
    CREATE TABLE IF NOT EXISTS settings (
        setting_key VARCHAR(100) PRIMARY KEY,
        setting_value TEXT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

/* ==========================================================================
   [BLOK 2] PROSES PENYIMPANAN KONFIGURASI PORTAL (POST)
   Menyimpan atau memperbarui pasangan key-value pengaturan situs.
   ========================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    $siteName    = trim($_POST['site_name'] ?? 'RhythmShowcase');
    $siteTagline = trim($_POST['site_tagline'] ?? 'Portal Katalog & Review Lagu Rhythm Game');
    $contactMail = trim($_POST['contact_email'] ?? 'admin@rhythmshowcase.local');
    $allowReview = isset($_POST['allow_user_reviews']) ? '1' : '0';
    $autoPublish = isset($_POST['auto_publish_reviews']) ? '1' : '0';

    $pairs = [
        'site_name'            => $siteName !== '' ? $siteName : 'RhythmShowcase',
        'site_tagline'         => $siteTagline,
        'contact_email'        => $contactMail,
        'allow_user_reviews'   => $allowReview,
        'auto_publish_reviews' => $autoPublish,
    ];

    $stmt = $pdo->prepare("
        INSERT INTO settings (setting_key, setting_value)
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
    ");

    foreach ($pairs as $k => $v) {
        $stmt->execute([$k, $v]);
    }

    $msg = 'Pengaturan portal berhasil disimpan.';
}

/* ==========================================================================
   [BLOK 3] PENGAMBILAN NILAI PENGATURAN SAAT INI DARI DATABASE
   ========================================================================== */
$rows = $pdo->query("SELECT setting_key, setting_value FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);
$cfg = [
    'site_name'            => $rows['site_name'] ?? 'RhythmShowcase',
    'site_tagline'         => $rows['site_tagline'] ?? 'Portal Katalog & Review Lagu Rhythm Game',
    'contact_email'        => $rows['contact_email'] ?? 'admin@rhythmshowcase.local',
    'allow_user_reviews'   => ($rows['allow_user_reviews'] ?? '1') === '1',
    'auto_publish_reviews' => ($rows['auto_publish_reviews'] ?? '1') === '1',
];
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pengaturan — RhythmShowcase Admin</title>
  <link rel="stylesheet" href="../assets/base.css?v=3">
  <link rel="stylesheet" href="../assets/admin.css?v=3">
</head>
<body class="admin-page">
  <!-- [BLOK 4] TOPBAR & SIDEBAR NAVIGASI ADMIN -->
  <header class="admin-topbar">
    <a class="brand" href="../user/index.php"><span class="brand-mark">♫</span> RhythmShowcase</a>
    <div class="admin-breadcrumb">Admin <span>/</span> Pengaturan</div>
    <a class="avatar" href="dashboard.php" aria-label="Profil admin">A</a>
  </header>

  <aside class="admin-sidebar">
    <p class="eyebrow">ADMIN PANEL</p>
    <nav aria-label="Navigasi admin">
      <a href="dashboard.php"><span>▦</span> Dashboard</a>
      <a href="review.php"><span>♫</span> Review Lagu</a>
      <a href="games.php"><span>◈</span> Game &amp; Lagu</a>
      <a class="selected" href="settings.php"><span>⚙</span> Pengaturan</a>
    </nav>
    <div class="admin-user"><span class="avatar">A</span><div><strong><?= e($_SESSION['user_name']) ?></strong><small>Administrator</small></div></div>
    <a class="logout-link" href="logout-warning.php">↪ <span>Logout</span></a>
  </aside>

  <!-- ======================================================================
       [BLOK 5] FORM PENGATURAN IDENTITAS & PREFERENSI KOMUNITAS
       ====================================================================== -->
  <main class="admin-content">
    <div class="admin-heading">
      <div>
        <h1>Pengaturan Portal</h1>
        <p class="muted">Atur identitas umum situs dan preferensi interaksi komunitas.</p>
      </div>
    </div>

    <?php if ($msg): ?>
      <div class="warning-note" style="margin-bottom:14px;"><strong>Berhasil:</strong> <?= e($msg) ?></div>
    <?php endif; ?>

    <form class="settings-grid" action="settings.php" method="post">
      <section class="info-card">
        <h2>Identitas Situs</h2>

        <label for="site-name">Nama Portal</label>
        <input id="site-name" name="site_name" type="text" value="<?= e($cfg['site_name']) ?>" required>

        <label for="site-tagline">Tagline Situs</label>
        <input id="site-tagline" name="site_tagline" type="text" value="<?= e($cfg['site_tagline']) ?>">

        <label for="contact-email">Email Kontak Admin</label>
        <input id="contact-email" name="contact_email" type="email" value="<?= e($cfg['contact_email']) ?>">
      </section>

      <section class="info-card">
        <h2>Preferensi Komunitas</h2>

        <label class="switch-row">
          <span>Izinkan pengguna mengirim ulasan lagu</span>
          <input type="checkbox" name="allow_user_reviews" <?= $cfg['allow_user_reviews'] ? 'checked' : '' ?>>
        </label>

        <label class="switch-row">
          <span>Langsung tampilkan ulasan komunitas tanpa moderasi</span>
          <input type="checkbox" name="auto_publish_reviews" <?= $cfg['auto_publish_reviews'] ? 'checked' : '' ?>>
        </label>
      </section>

      <div class="settings-submit" style="grid-column: 1 / -1;">
        <button class="button button-primary" type="submit" name="save_settings">Simpan Pengaturan</button>
        <small class="muted">Perubahan diterapkan langsung pada portal RhythmShowcase.</small>
      </div>
    </form>
  </main>
</body>
</html>
