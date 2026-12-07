# RhythmShowcase

Aplikasi web katalog dan ulasan lagu *rhythm game* (Project Sekai, BanG Dream!, BanG Dream! Our Notes) berbasis PHP Native dan MySQL.

## Fitur Utama
- **Autentikasi & Hak Akses:** Registrasi pengguna, login multi-role (`user` & `admin`), enkripsi kata sandi (`password_hash`), dan manajemen sesi PHP.
- **Katalog & Pencarian Dinamis:** Jelajahi lagu, filter berdasarkan game dan tingkat kesulitan, serta pencarian kata kunci.
- **Artikel Review & Ulasan Komunitas:** Halaman detail lagu lengkap dengan artikel review resmi dari admin dan form komentar/rating dari pengguna terdaftar.
- **Panel Administrator (CRUD):** Pengelolaan daftar game, penambahan lagu baru, serta pembuatan, penyuntingan, dan penghapusan artikel review.

## Cara Instalasi
1. Salin folder proyek ke direktori server lokal (`htdocs` pada XAMPP atau `www` pada Laragon).
2. Buat database baru bernama `rhythmshowcase` di MySQL / phpMyAdmin.
3. Impor file `rhythmshowcase.sql` ke dalam database `rhythmshowcase`.
4. Sesuaikan konfigurasi koneksi pada `config/database.php` jika diperlukan (default: user `root`, password kosong).
5. Buka aplikasi melalui browser (`http://localhost/RhytmShowcase-main/` atau virtual host yang dikonfigurasi).

## Akun Uji Coba
- **Admin:** `admin@rhythmshowcase.id` | Password: `password`
- **User:** Daftar langsung melalui halaman `user/register.php`
