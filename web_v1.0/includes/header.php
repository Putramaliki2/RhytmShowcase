<?php
/* ==========================================================================
   [BLOK 1] PERSIAPAN VARIABEL NAVIGASI & SESI PENGGUNA
   Mendeteksi halaman aktif, menyiapkan inisial avatar user, dan mengatur
   visibilitas kotak pencarian global di header.
   ========================================================================== */
$currentPage = basename($_SERVER['PHP_SELF']);
$userName    = $_SESSION['user_name'] ?? '';
$userRole    = $_SESSION['role'] ?? '';
$initial     = $userName !== '' ? strtoupper(mb_substr($userName, 0, 1)) : '?';
$showSearch  = empty($hideHeaderSearch);
?>
<!-- ========================================================================
     [BLOK 2] STRUKTUR HEADER, MENU NAVIGASI, PENCARIAN & DROPDOWN AKUN
     ======================================================================== -->
<header class="site-header">
  <!-- Logo Brand -->
  <a class="brand" href="index.php">
    <span class="brand-mark">♫</span> RhythmShowcase
  </a>

  <!-- Navigasi Utama Halaman Publik -->
  <nav class="main-nav" aria-label="Navigasi utama">
    <a href="index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Home</a>
    <a href="catalog.php" class="<?= in_array($currentPage, ['catalog.php', 'detail.php'], true) ? 'active' : '' ?>">Katalog</a>
  </nav>

  <!-- Kotak Pencarian Global (Muncul di semua halaman kecuali Home) -->
  <?php if ($showSearch): ?>
    <form class="header-search" action="catalog.php" method="get" role="search">
      <label class="sr-only" for="global-search">Cari lagu atau game</label>
      <input id="global-search" name="q" type="search" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Cari lagu, game, atau judul...">
    </form>
  <?php endif; ?>

  <!-- Avatar & Dropdown Profil / Logout -->
  <div class="account-menu">
    <?php if (isset($_SESSION['user_id'])): ?>
      <button type="button" class="avatar" id="account-toggle" aria-expanded="false" aria-label="Menu akun">
        <?= e($initial) ?>
      </button>
      <div class="account-dropdown" id="account-dropdown">
        <div class="account-dropdown-head">
          <strong><?= e($userName) ?></strong>
          <small><?= e($userRole) ?></small>
        </div>
        <?php if ($userRole === 'admin'): ?>
          <a href="../admin/dashboard.php">Panel Admin</a>
        <?php endif; ?>
        <a href="logout.php" class="logout-item">Keluar (Logout)</a>
      </div>
    <?php else: ?>
      <a class="avatar" href="login.php" title="Masuk ke Akun" aria-label="Masuk ke akun">?</a>
    <?php endif; ?>
  </div>
</header>

<!-- ========================================================================
     [BLOK 3] SCRIPT TOGGLE DROPDOWN MENU AKUN
     Membuka atau menutup popup profil saat tombol avatar diklik.
     ======================================================================== -->
<?php if (isset($_SESSION['user_id'])): ?>
<script>
  (function () {
    const toggle = document.getElementById('account-toggle');
    const dropdown = document.getElementById('account-dropdown');
    if (!toggle || !dropdown) return;

    toggle.addEventListener('click', function (e) {
      e.stopPropagation();
      const isOpen = dropdown.classList.toggle('open');
      toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });

    document.addEventListener('click', function (e) {
      if (!dropdown.contains(e.target) && e.target !== toggle) {
        dropdown.classList.remove('open');
        toggle.setAttribute('aria-expanded', 'false');
      }
    });
  })();
</script>
<?php endif; ?>
