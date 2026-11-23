-- backup before maternity migration heal_maternity_cpon, zaza_445, 2026-11-23T20:06:51+02:00
DROP TABLE IF EXISTS `maternity_cpon`;
CREATE TABLE `maternity_cpon` (
  `id` int NOT NULL AUTO_INCREMENT,
  `patient_id` int NOT NULL,
  `section` varchar(100) DEFAULT NULL,
  `complaint` varchar(255) DEFAULT NULL,
  `cpon1` varchar(100) DEFAULT NULL,
  `cpon2` varchar(100) DEFAULT NULL,
  `cpon3` varchar(100) DEFAULT NULL,
  `cpon4` varchar(100) DEFAULT NULL,
  `comments` text,
  `next_consultation` date DEFAULT NULL,
  `user_id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `comment1` text,
  `comment2` text,
  `comment3` text,
  `comment4` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
