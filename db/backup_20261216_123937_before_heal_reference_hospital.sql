-- backup before maternity migration heal_reference_hospital, remera_0023, 2026-12-16T12:39:37+02:00
DROP TABLE IF EXISTS `reference_hospital`;
CREATE TABLE `reference_hospital` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `ref_fosaid` varchar(6) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `reference_hospital` (`id`,`0`,`name`,`1`,`ref_fosaid`,`2`) VALUES ('1','1','Kibagabaga L2TH','Kibagabaga L2TH','0022','0022');
