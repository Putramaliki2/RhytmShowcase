<?php
/* ==========================================================================
   [BLOK 1] PENGHAPUSAN SESI & COOKIE LOGIN
   Menghapus seluruh data sesi aktif, membersihkan cookie sesi, lalu mengarahkan
   pengguna kembali ke beranda publik.
   ========================================================================== */
session_start();
$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();
header("Location: user/index.php");
exit;
