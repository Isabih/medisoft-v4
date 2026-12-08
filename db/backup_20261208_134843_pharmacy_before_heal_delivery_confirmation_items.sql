-- backup before the pharmacy schema repair, 2026-12-08T13:48:43+02:00
DROP TABLE IF EXISTS `delivery_confirmation_items`;
CREATE TABLE `delivery_confirmation_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `delivery_confirmation_id` int DEFAULT NULL,
  `purchase_order_item_id` int DEFAULT NULL,
  `quantity_received` int DEFAULT NULL,
  `quantity_verified` int DEFAULT NULL,
  `notes` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
