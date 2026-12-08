-- backup before the pharmacy schema repair, 2026-12-08T13:48:40+02:00
DROP TABLE IF EXISTS `delivery_confirmations`;
CREATE TABLE `delivery_confirmations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `delivery_number` varchar(50) DEFAULT NULL,
  `purchase_order_id` int DEFAULT NULL,
  `delivery_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `confirmed_by` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
