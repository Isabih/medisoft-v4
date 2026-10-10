-- backup before maternity migration 050, zaza_445, 2026-10-06T10:53:52+02:00
DROP TABLE IF EXISTS `postpartum`;
CREATE TABLE `postpartum` (
  `id` int NOT NULL AUTO_INCREMENT,
  `patient_id` int NOT NULL,
  `done_on` datetime DEFAULT NULL,
  `heart_rate` varchar(50) DEFAULT NULL,
  `temperature` varchar(50) DEFAULT NULL,
  `breast` int DEFAULT NULL COMMENT '1.colostrum,2.nocolostrum',
  `respiratory_rate` varchar(50) DEFAULT NULL,
  `paleur_conjoctive` tinyint(1) DEFAULT NULL COMMENT 'yes or no',
  `pertes` varchar(150) DEFAULT NULL,
  `obervation` text,
  `user_id` int NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
INSERT INTO `postpartum` (`id`,`0`,`patient_id`,`1`,`done_on`,`2`,`heart_rate`,`3`,`temperature`,`4`,`breast`,`5`,`respiratory_rate`,`6`,`paleur_conjoctive`,`7`,`pertes`,`8`,`obervation`,`9`,`user_id`,`10`,`created_at`,`11`) VALUES ('1','1','2054','2054','2026-01-12 00:00:00','2026-01-12 00:00:00','70','70','36.9','36.9','1','1','20','20','1','1','normal','normal','stable','stable','12','12','2026-01-14 18:05:19','2026-01-14 18:05:19');
INSERT INTO `postpartum` (`id`,`0`,`patient_id`,`1`,`done_on`,`2`,`heart_rate`,`3`,`temperature`,`4`,`breast`,`5`,`respiratory_rate`,`6`,`paleur_conjoctive`,`7`,`pertes`,`8`,`obervation`,`9`,`user_id`,`10`,`created_at`,`11`) VALUES ('2','2','9626','9626','2026-09-25 00:00:00','2026-09-25 00:00:00','80','80','36.8','36.8','1','1','18','18','2','2','normal','normal','test','test','1','1','2026-09-25 14:09:47','2026-09-25 14:09:47');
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
