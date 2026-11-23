-- backup before the core schema repair, 2026-11-23T21:54:58+02:00
DROP TABLE IF EXISTS `anc_chw_assignments`;
CREATE TABLE `anc_chw_assignments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `chw_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `note` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `assigned_by_user_id` int unsigned DEFAULT NULL,
  `assigned_at` datetime NOT NULL,
  `closed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_chw_patient_open` (`patient_id`,`closed_at`),
  KEY `fk_anc_chw_user` (`assigned_by_user_id`),
  CONSTRAINT `fk_anc_chw_patient` FOREIGN KEY (`patient_id`) REFERENCES `anc_patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_anc_chw_user` FOREIGN KEY (`assigned_by_user_id`) REFERENCES `anc_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `anc_chw_assignments` (`id`,`patient_id`,`chw_name`,`note`,`assigned_by_user_id`,`assigned_at`,`closed_at`) VALUES ('5','ANC-2026-0012','Josephine Mukamana — Gasharu','Trace urgently — past EDD','1','2026-08-17 21:59:00',NULL);
