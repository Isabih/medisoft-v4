-- backup before 2026-09-25 maternity migrations, zaza_445, 2026-09-25T15:05:09+02:00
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
  `row_index` int NOT NULL DEFAULT '0',
  `overall_comment_cpon1` text,
  `overall_comment_cpon2` text,
  `overall_comment_cpon3` text,
  `overall_comment_cpon4` text,
  PRIMARY KEY (`id`),
  KEY `ix_maternity_cpon_key` (`patient_id`,`section`,`complaint`,`row_index`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
DROP TABLE IF EXISTS `postnatal`;
CREATE TABLE `postnatal` (
  `id` int NOT NULL AUTO_INCREMENT,
  `patient_id` int NOT NULL,
  `done_on` datetime DEFAULT NULL,
  `fc` int DEFAULT NULL,
  `temperature` decimal(4,1) DEFAULT NULL,
  `respiration_rate` int DEFAULT NULL,
  `conjuctive_muqueuse` varchar(150) DEFAULT NULL,
  `ombilic` varchar(150) DEFAULT NULL,
  `obserrvation` text,
  `user_id` int NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
INSERT INTO `postnatal` (`id`,`0`,`patient_id`,`1`,`done_on`,`2`,`fc`,`3`,`temperature`,`4`,`respiration_rate`,`5`,`conjuctive_muqueuse`,`6`,`ombilic`,`7`,`obserrvation`,`8`,`user_id`,`9`,`created_at`,`10`) VALUES ('1','1','2054','2054','2026-01-12 00:00:00','2026-01-12 00:00:00','142','142','37.0','37.0','42','42','colored','colored','propre','propre','stable','stable','12','12','2026-01-14 18:06:12','2026-01-14 18:06:12');
INSERT INTO `postnatal` (`id`,`0`,`patient_id`,`1`,`done_on`,`2`,`fc`,`3`,`temperature`,`4`,`respiration_rate`,`5`,`conjuctive_muqueuse`,`6`,`ombilic`,`7`,`obserrvation`,`8`,`user_id`,`9`,`created_at`,`10`) VALUES ('2','2','9626','9626','2026-09-25 00:00:00','2026-09-25 00:00:00','130','130','37.0','37.0','40','40','pink','pink','clean','clean','test','test','1','1','2026-09-25 14:09:47','2026-09-25 14:09:47');
