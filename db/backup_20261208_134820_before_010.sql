-- backup before maternity migration 010, nyanza_0040, 2026-12-08T13:48:20+02:00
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
