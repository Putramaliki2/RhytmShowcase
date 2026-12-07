<?php
/* ==========================================================================
   [BLOK 1] INISIALISASI SESI GLOBAL
   Memulai session di satu tempat terpusat agar bisa dipakai di semua halaman.
   ========================================================================== */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ==========================================================================
   [BLOK 2] KONFIGURASI & KONEKSI DATABASE PDO (MYSQL)
   Menghubungkan aplikasi ke database MySQL menggunakan PDO dengan mode error
   exception dan anti SQL Injection.
   ========================================================================== */
$host     = 'localhost';
$dbname   = 'rhythmshowcase';
$username = 'root';
$password = ''; // Kosongkan jika default XAMPP/Laragon, atau isi sesuai password MySQL-mu

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Tampilkan error jelas saat development
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Hasil query otomatis berbentuk array asosiatif
            PDO::ATTR_EMULATE_PREPARES   => false,                  // Gunakan prepared statement asli MySQL (anti SQL Injection)
        ]
    );
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

/* ==========================================================================
   [BLOK 3] FUNGSI HELPER KEAMANAN OUTPUT (ANTI-XSS)
   Mengamankan string dari database sebelum dicetak ke elemen HTML.
   ========================================================================== */
function e($string) {
    return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
}
?>
