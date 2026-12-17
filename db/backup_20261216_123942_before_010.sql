-- backup before maternity migration 010, remera_0023, 2026-12-16T12:39:42+02:00
DROP TABLE IF EXISTS `surveillance`;
CREATE TABLE `surveillance` (
  `id` int NOT NULL AUTO_INCREMENT,
  `patient_id` int NOT NULL,
  `done_on` datetime DEFAULT NULL,
  `bp_diastolic` int DEFAULT NULL,
  `bp_systolic` int DEFAULT NULL,
  `temperature` int DEFAULT NULL,
  `heart_rate` int DEFAULT NULL,
  `fhr` int DEFAULT NULL,
  `state_membrane` int DEFAULT NULL COMMENT '1.ruptured,2.intact',
  `date_time_membrane` datetime DEFAULT NULL,
  `quanttity_amniotic` int DEFAULT NULL COMMENT '1.noraml,2.hydraminius,3.olgominius',
  `color_amniotic` int DEFAULT NULL COMMENT '1.clear,2.meconium,3.blood',
  `odor_amniotic` varchar(200) DEFAULT NULL,
  `molding` int DEFAULT NULL,
  `cervical_duratation` int DEFAULT NULL,
  `head_descent` int DEFAULT NULL,
  `duration_sec` int DEFAULT NULL,
  `duration_min` int DEFAULT NULL,
  `observation` text,
  `user_id` int NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
INSERT INTO `surveillance` (`id`,`0`,`patient_id`,`1`,`done_on`,`2`,`bp_diastolic`,`3`,`bp_systolic`,`4`,`temperature`,`5`,`heart_rate`,`6`,`fhr`,`7`,`state_membrane`,`8`,`date_time_membrane`,`9`,`quanttity_amniotic`,`10`,`color_amniotic`,`11`,`odor_amniotic`,`12`,`molding`,`13`,`cervical_duratation`,`14`,`head_descent`,`15`,`duration_sec`,`16`,`duration_min`,`17`,`observation`,`18`,`user_id`,`19`,`created_at`,`20`) VALUES ('1','1','8296','8296','2026-01-19 23:03:00','2026-01-19 23:03:00','76','76','120','120','37','37','48','48','140','140','2','2',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'0','0','6','6','3','3','30','30','30','30',NULL,NULL,'42','42','2026-01-19 14:31:17','2026-01-19 14:31:17');
