-- backup before maternity migration 010, zaza_445, 2026-09-28T13:27:32+02:00
DROP TABLE IF EXISTS `surveillance`;
CREATE TABLE `surveillance` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` int DEFAULT NULL,
  `done_on` datetime DEFAULT NULL,
  `bp_diastolic` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bp_systolic` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `temperature` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `heart_rate` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fhr` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `state_membrane` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_time_membrane` datetime DEFAULT NULL,
  `quanttity_amniotic` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `color_amniotic` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `odor_amniotic` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `molding` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cervical_duratation` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `head_descent` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `duration_sec` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `duration_min` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observation` text COLLATE utf8mb4_unicode_ci,
  `user_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_surveillance_patient` (`patient_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `surveillance` (`id`,`0`,`patient_id`,`1`,`done_on`,`2`,`bp_diastolic`,`3`,`bp_systolic`,`4`,`temperature`,`5`,`heart_rate`,`6`,`fhr`,`7`,`state_membrane`,`8`,`date_time_membrane`,`9`,`quanttity_amniotic`,`10`,`color_amniotic`,`11`,`odor_amniotic`,`12`,`molding`,`13`,`cervical_duratation`,`14`,`head_descent`,`15`,`duration_sec`,`16`,`duration_min`,`17`,`observation`,`18`,`user_id`,`19`) VALUES ('1','1','9626','9626','2026-09-25 06:00:00','2026-09-25 06:00:00','76','76','118','118','36.8','36.8','84','84','140','140','2','2',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'0','0','5','5','4','4','30','30','3','3','Admitted in active labour','Admitted in active labour','1','1');
INSERT INTO `surveillance` (`id`,`0`,`patient_id`,`1`,`done_on`,`2`,`bp_diastolic`,`3`,`bp_systolic`,`4`,`temperature`,`5`,`heart_rate`,`6`,`fhr`,`7`,`state_membrane`,`8`,`date_time_membrane`,`9`,`quanttity_amniotic`,`10`,`color_amniotic`,`11`,`odor_amniotic`,`12`,`molding`,`13`,`cervical_duratation`,`14`,`head_descent`,`15`,`duration_sec`,`16`,`duration_min`,`17`,`observation`,`18`,`user_id`,`19`) VALUES ('2','2','9626','9626','2026-09-25 08:00:00','2026-09-25 08:00:00','80','80','120','120','36.9','36.9','88','88','144','144','2','2',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'0','0','6','6','3','3','40','40','3','3',NULL,NULL,'1','1');
INSERT INTO `surveillance` (`id`,`0`,`patient_id`,`1`,`done_on`,`2`,`bp_diastolic`,`3`,`bp_systolic`,`4`,`temperature`,`5`,`heart_rate`,`6`,`fhr`,`7`,`state_membrane`,`8`,`date_time_membrane`,`9`,`quanttity_amniotic`,`10`,`color_amniotic`,`11`,`odor_amniotic`,`12`,`molding`,`13`,`cervical_duratation`,`14`,`head_descent`,`15`,`duration_sec`,`16`,`duration_min`,`17`,`observation`,`18`,`user_id`,`19`) VALUES ('3','3','9626','9626','2026-09-25 10:00:00','2026-09-25 10:00:00','92','92','142','142','37.0','37.0','96','96','165','165','1','1','2026-09-25 09:40:00','2026-09-25 09:40:00','1','1','2','2','Normal / None','Normal / None','1','1','7','7','2','2','45','45','4','4','Meconium stained liquor, FHR 165 - doctor informed','Meconium stained liquor, FHR 165 - doctor informed','1','1');
INSERT INTO `surveillance` (`id`,`0`,`patient_id`,`1`,`done_on`,`2`,`bp_diastolic`,`3`,`bp_systolic`,`4`,`temperature`,`5`,`heart_rate`,`6`,`fhr`,`7`,`state_membrane`,`8`,`date_time_membrane`,`9`,`quanttity_amniotic`,`10`,`color_amniotic`,`11`,`odor_amniotic`,`12`,`molding`,`13`,`cervical_duratation`,`14`,`head_descent`,`15`,`duration_sec`,`16`,`duration_min`,`17`,`observation`,`18`,`user_id`,`19`) VALUES ('4','4','9626','9626','2026-09-25 11:30:00','2026-09-25 11:30:00','84','84','130','130','37.0','37.0','90','90','150','150','1','1',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'1','1','9','9','1','1','50','50','4','4',NULL,NULL,'1','1');
