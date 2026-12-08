-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 07, 2026 at 02:39 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `rhythmshowcase`
--

-- --------------------------------------------------------

--
-- Table structure for table `games`
--

CREATE TABLE `games` (
  `id` int(11) NOT NULL,
  `name` varchar(80) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `cover_image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `games`
--

INSERT INTO `games` (`id`, `name`, `is_active`, `created_at`, `cover_image`) VALUES
(1, 'Project Sekai', 1, '2026-11-30 02:28:33', 'game_1796318176_7275.webp'),
(2, 'BanG Dream!', 1, '2026-11-30 02:28:33', 'game_1796317892_2969.webp'),
(3, 'BanG Dream! Our Notes', 1, '2026-11-30 02:28:33', 'game_1796631118_2980.webp'),
(4, 'Rotaeno', 1, '2026-12-07 09:04:33', 'game_1796634273_1131.webp');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `song_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `title` varchar(140) NOT NULL,
  `summary` text NOT NULL,
  `body` text NOT NULL,
  `pros` text DEFAULT NULL,
  `cons` text DEFAULT NULL,
  `video_url` varchar(255) DEFAULT NULL,
  `cover_image` varchar(255) DEFAULT NULL,
  `status` enum('draft','published') NOT NULL DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `song_id`, `admin_id`, `title`, `summary`, `body`, `pros`, `cons`, `video_url`, `cover_image`, `status`, `created_at`, `updated_at`) VALUES
(4, 8, 1, 'Lagu Louder Bang Dream', 'Lagu Dari Bandori ini sangat seru', 'ini lagu dari roselia yang cukup terkenal dan sudah sangat banyak sekali dimainkan', '', '', 'https://youtu.be/PdAZiDjsgDo?si=0_UHJ85mKvTuJhTw', NULL, 'published', '2026-11-30 19:52:20', '2026-11-30 19:52:20'),
(5, 10, 1, 'keren', 'alamak gilanyo', 'aku suka kamuu', '', '', 'https://youtu.be/ibhvJFJifoA?si=JtWkt8lkn8r7wUFF', NULL, 'published', '2026-12-01 05:42:08', '2026-12-01 05:42:08'),
(6, 11, 1, 'Review lagu The intense voice of hatsune miku', 'salah satu lagu yang sangat sering di lihat dalam game project sekai', 'Salah satu kelebihan dari lagu ini adalah bagian ref nya yang sangat menegangkan tetapi mengasyikan', 'lagu menyenangkan\r\nbeat yang mendebarkan\r\nsalah satu lagu yg sangat cocok untuk melatih diri menuju level yg lebih tinggi', 'pattern yg harus menggunakan lebih dari 2 jari di level masternya\r\nbpm yang tinggi', 'https://youtu.be/5IPmX9eGdqA?si=AjJ7DycAi9Vd9yvc', NULL, 'published', '2026-12-03 09:11:45', '2026-12-03 09:12:07'),
(8, 13, 1, 'Kamu mau berantemin lagu?! Mending jangan, daripada kapok mainin lagu ini', 'salah satu paling gila di gamenya', 'pokoknya jangan sampe nantangin deh', 'beat yang seru\r\nmusik yang menegangkan', 'bpm yang tinggi', 'https://youtu.be/Kts_idO6pKQ?si=PxZLbMwTO79z1tij', NULL, 'published', '2026-12-07 08:49:29', '2026-12-07 08:59:03'),
(10, 16, 1, 'Mau main lagu yang fresh dan mengasyikan di BangDream Our Note? coba mainin lagu everscape dari millsage ini!!', 'Salah satu lagu yang melekat banget di game ini', 'Lagu yang menenangkan tetapi beat yang menegangkan', 'lagu yang mengasyikan\r\nbeat yang merdu', 'Jarak antar note yang masih terlalu liar', 'https://youtu.be/Nua0KxxAcds?si=3DRNyPoPpkxUBBrA', NULL, 'published', '2026-12-07 12:38:22', '2026-12-07 12:38:27');

-- --------------------------------------------------------

--
-- Table structure for table `songs`
--

CREATE TABLE `songs` (
  `id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  `title` varchar(140) NOT NULL,
  `artist` varchar(100) NOT NULL,
  `bpm` int(11) NOT NULL,
  `duration` varchar(10) NOT NULL,
  `difficulty` varchar(30) NOT NULL,
  `pattern_count` varchar(20) DEFAULT NULL,
  `cover_theme` varchar(20) DEFAULT 'cover-cyan',
  `cover_image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `songs`
--

INSERT INTO `songs` (`id`, `game_id`, `title`, `artist`, `bpm`, `duration`, `difficulty`, `pattern_count`, `cover_theme`, `cover_image`, `created_at`) VALUES
(8, 2, 'Louder', 'Roselia', 190, '2:15', 'Hard', '680+', 'cover-violet', 'cover_1796309065_7167.png', '2026-11-30 02:29:26'),
(10, 1, 'The End Of Hatsune Mike', '...', 180, '2:30', 'Pemula', '', 'cover-pink', 'cover_1796308764_3415.png', '2026-12-01 05:40:47'),
(11, 1, 'The Intense Voice of Hatsune Miku', 'cosMo@Bousou-P', 200, '2:40', 'Veteran', '', 'cover-violet', 'cover_1796288886_4530.png', '2026-12-03 09:08:06'),
(13, 1, 'Dont Fight The Music', 'Chroma', 200, '2:40', 'Veteran', '', 'cover-cyan', 'cover_1796633528_8867.webp', '2026-12-07 08:45:53'),
(16, 3, 'Everscape', 'Fujii Kentaro/Sena Mizuki', 200, '2:20', 'Hard', '', 'cover-cyan', 'cover_1796647102_6962.webp', '2026-12-07 12:34:36');

-- --------------------------------------------------------

--
-- Table structure for table `song_comments`
--

CREATE TABLE `song_comments` (
  `id` int(11) NOT NULL,
  `song_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL DEFAULT 5,
  `content` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `song_comments`
--

INSERT INTO `song_comments` (`id`, `song_id`, `user_id`, `rating`, `content`, `created_at`) VALUES
(1, 10, 1, 5, 'sasasaassasasas', '2026-12-03 16:40:34'),
(2, 11, 3, 5, 'wow snagat jelas', '2026-12-07 05:34:12'),
(3, 11, 5, 5, 'gila banget level ini', '2026-12-07 07:01:32'),
(4, 8, 5, 5, 'gila jir sumpah', '2026-12-07 07:03:19'),
(5, 8, 3, 5, 'amboyyy gila banget cik', '2026-12-07 07:27:37'),
(8, 9, 3, 5, 'sasa', '2026-12-07 07:39:52'),
(9, 16, 3, 5, 'Wadehelll', '2026-12-07 12:39:45');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(60) NOT NULL,
  `email` varchar(254) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'Administrator', 'admin@rhythmshowcase.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '2026-11-30 02:26:49'),
(2, 'MikuLover', 'user@rhythmshowcase.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', '2026-11-30 02:26:49'),
(3, 'Shiro', 'ghassanrizki07@gmail.com', '$2y$10$6PiO0HMUh6l1Wi5Lm9glOuWQmDIkVyMC8rFMdvRbwzOQSRPkV9OGO', 'user', '2026-11-30 19:42:00'),
(4, 'Shiina', 'rizman@gmail.com', '$2y$10$SWODc/5r.wtMvg8XDeQgZOwkSBo3c9MdOm2BPJFpOky8adt3PilJa', 'user', '2026-12-07 07:00:36'),
(5, 'king syapiq', 'syapicool@gmail.com', '$2y$10$J7XG.M8YkPT3okA9ZyhBpueq4oInSR8egJ3w.QC2AjVzFZ58Or8Qe', 'user', '2026-12-07 07:01:16'),
(6, 'shina', 'shin@gmail.com', '$2y$10$gh0sjo6RESlZOrl254/fYuR4I1USJ6yApP8lgZbNwvc.M0mbEyYnm', 'user', '2026-12-07 12:46:55');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `games`
--
ALTER TABLE `games`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_reviews_song` (`song_id`),
  ADD KEY `fk_reviews_admin` (`admin_id`);

--
-- Indexes for table `songs`
--
ALTER TABLE `songs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_songs_game` (`game_id`);

--
-- Indexes for table `song_comments`
--
ALTER TABLE `song_comments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `games`
--
ALTER TABLE `games`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `songs`
--
ALTER TABLE `songs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `song_comments`
--
ALTER TABLE `song_comments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `fk_reviews_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reviews_song` FOREIGN KEY (`song_id`) REFERENCES `songs` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `songs`
--
ALTER TABLE `songs`
  ADD CONSTRAINT `fk_songs_game` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
