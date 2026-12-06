DROP TABLE IF EXISTS `games`;
CREATE TABLE `games` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `games` VALUES 
(1,'Project Sekai',1,'2026-11-30 02:28:33'),
(2,'BanG Dream!',1,'2026-11-30 02:28:33'),
(3,'BanG Dream! Our Notes',1,'2026-11-30 02:28:33');

DROP TABLE IF EXISTS `reviews`;
CREATE TABLE `reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_reviews_song` (`song_id`),
  KEY `fk_reviews_admin` (`admin_id`),
  CONSTRAINT `fk_reviews_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_reviews_song` FOREIGN KEY (`song_id`) REFERENCES `songs` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `reviews` VALUES (4,8,1,'Lagu Louder Bang Dream','Lagu Dari Bandori ini sangat seru','ini lagu dari roselia yang cukup terkenal dan sudah sangat banyak sekali dimainkan','','','https://youtu.be/PdAZiDjsgDo?si=0_UHJ85mKvTuJhTw',NULL,'published','2026-11-30 19:52:20','2026-11-30 19:52:20');

DROP TABLE IF EXISTS `songs`;
CREATE TABLE `songs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `game_id` int(11) NOT NULL,
  `title` varchar(140) NOT NULL,
  `artist` varchar(100) NOT NULL,
  `bpm` int(11) NOT NULL,
  `duration` varchar(10) NOT NULL,
  `difficulty` varchar(30) NOT NULL,
  `pattern_count` varchar(20) DEFAULT NULL,
  `cover_theme` varchar(20) DEFAULT 'cover-cyan',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_songs_game` (`game_id`),
  CONSTRAINT `fk_songs_game` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `songs` VALUES (4,1,'Hatsune Miku Dance','sasakure.UK',185,'2:45','Veteran','720+','cover-pink','2026-11-30 02:28:53'),
(5,2,'Louder','Roselia',190,'2:15','Hard','680+','cover-violet','2026-11-30 02:28:53'),(6,3,'Starry Beat','Poppin\'Party',172,'2:30','Normal','510+','cover-blue','2026-11-30 02:28:53'),(7,1,'Hatsune Miku Dance','sasakure.UK',185,'2:45','Veteran','720+','cover-pink','2026-11-30 02:29:26'),(8,2,'Louder','Roselia',190,'2:15','Hard','680+','cover-violet','2026-11-30 02:29:26'),(9,3,'Starry Beat','Poppin\'Party',172,'2:30','Normal','510+','cover-blue','2026-11-30 02:29:26');

DROP TABLE IF EXISTS `user_reviews`;
CREATE TABLE `user_reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `song_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL CHECK (`rating` between 1 and 5),
  `content` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_user_reviews_song` (`song_id`),
  KEY `fk_user_reviews_user` (`user_id`),
  CONSTRAINT `fk_user_reviews_song` FOREIGN KEY (`song_id`) REFERENCES `songs` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_user_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `user_reviews` VALUES (2,4,2,5,'Chart-nya penuh kejutan dan bikin nagih.','2026-11-30 02:31:15'),
(3,7,3,4,'Gila banget lagunya','2026-11-30 19:42:31');

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL,
  `email` varchar(254) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` VALUES 
(1,'Administrator','admin@rhythmshowcase.id','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin','2026-11-30 02:26:49'),
(2,'MikuLover','user@rhythmshowcase.id','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user','2026-11-30 02:26:49'),
(3,'Shiro','ghassanrizki07@gmail.com','$2y$10$6PiO0HMUh6l1Wi5Lm9glOuWQmDIkVyMC8rFMdvRbwzOQSRPkV9OGO','user','2026-11-30 19:42:00');