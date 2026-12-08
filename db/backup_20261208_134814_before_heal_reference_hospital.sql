-- backup before maternity migration heal_reference_hospital, nyanza_0040, 2026-12-08T13:48:14+02:00
DROP TABLE IF EXISTS `reference_hospital`;
CREATE TABLE `reference_hospital` (
  `id` int NOT NULL AUTO_INCREMENT,
  `province` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `district` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `name` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `ref_fosaid` varchar(6) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `reference_hospital` (`id`,`0`,`province`,`1`,`district`,`2`,`name`,`3`,`ref_fosaid`,`4`) VALUES ('1','1','Southern Province','Southern Province','Nyanza','Nyanza','Nyanza District Hospital','Nyanza District Hospital','0049','0049');
