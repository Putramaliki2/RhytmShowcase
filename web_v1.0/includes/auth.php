<?php
/* ==========================================================================
   INCLUDES / AUTH.PHP — PUSAT LOGIKA LOGIN & PROTEKSI ROLE (ADMIN / USER)
   ========================================================================== */

/**
 * Mengarahkan pengguna ke halaman tujuan sesuai role-nya.
 */
function redirectByRole(string $role, string $userHome = '../user/index.php', string $adminHome = '../admin/dashboard.php'): void {
    if ($role === 'admin') {
        header("Location: " . $adminHome);
    } else {
        header("Location: " . $userHome);
    }
    exit;
}

/**
 * Memproses form login untuk semua role (user & admin).
 * Mengembalikan pesan error string jika gagal, atau langsung redirect jika berhasil.
 */
function processLogin(PDO $pdo, string $email, string $password): string {
    $email = trim($email);

    if ($email === '' || $password === '') {
        return 'Email dan kata sandi wajib diisi.';
    }

    $stmt = $pdo->prepare("SELECT id, name, email, password_hash, role FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['role']      = $user['role'];

        redirectByRole($user['role']);
    }

    return 'Email atau kata sandi yang kamu masukkan salah.';
}

/**
 * Proteksi khusus halaman Admin (taruh di bagian atas file-file admin/).
 */
function requireAdmin(): void {
    if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
        header("Location: ../user/login.php");
        exit;
    }
}