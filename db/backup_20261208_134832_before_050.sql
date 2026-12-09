-- backup before maternity migration 050, nyanza_0040, 2026-12-08T13:48:32+02:00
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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
INSERT INTO `postpartum` (`id`,`0`,`patient_id`,`1`,`done_on`,`2`,`heart_rate`,`3`,`temperature`,`4`,`breast`,`5`,`respiratory_rate`,`6`,`paleur_conjoctive`,`7`,`pertes`,`8`,`obervation`,`9`,`user_id`,`10`,`created_at`,`11`) VALUES ('1','1','4246','4246','2026-02-19 00:00:00','2026-02-19 00:00:00','83','83','36','36','1','1','19','19','2','2','persistent ofred lochia','persistent ofred lochia','normal  condition','normal  condition','27','27','2026-02-19 16:24:53','2026-02-19 16:24:53');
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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
INSERT INTO `postnatal` (`id`,`0`,`patient_id`,`1`,`done_on`,`2`,`fc`,`3`,`temperature`,`4`,`respiration_rate`,`5`,`conjuctive_muqueuse`,`6`,`ombilic`,`7`,`obserrvation`,`8`,`user_id`,`9`,`created_at`,`10`) VALUES ('1','1','4246','4246','2026-02-19 00:00:00','2026-02-19 00:00:00','-3','-3','36.0','36.0','30','30','colored','colored','proper','proper','normal condition','normal condition','27','27','2026-02-19 16:26:18','2026-02-19 16:26:18');
