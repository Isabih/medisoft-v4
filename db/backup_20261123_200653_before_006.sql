-- backup before maternity migration 006, zaza_445, 2026-11-23T20:06:53+02:00
DROP TABLE IF EXISTS `postnatal`;
CREATE TABLE `postnatal` (
  `id` int NOT NULL AUTO_INCREMENT,
  `patient_id` int NOT NULL,
  `done_on` datetime DEFAULT NULL,
  `fc` int DEFAULT NULL,
  `temperature` int DEFAULT NULL,
  `respiration_rate` int DEFAULT NULL,
  `conjuctive_muqueuse` varchar(150) DEFAULT NULL,
  `ombilic` varchar(150) DEFAULT NULL,
  `obserrvation` text,
  `user_id` int NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
INSERT INTO `postnatal` (`id`,`0`,`patient_id`,`1`,`done_on`,`2`,`fc`,`3`,`temperature`,`4`,`respiration_rate`,`5`,`conjuctive_muqueuse`,`6`,`ombilic`,`7`,`obserrvation`,`8`,`user_id`,`9`,`created_at`,`10`) VALUES ('1','1','2054','2054','2026-01-12 00:00:00','2026-01-12 00:00:00','142','142','37','37','42','42','colored','colored','propre','propre','stable','stable','12','12','2026-01-14 18:06:12','2026-01-14 18:06:12');
