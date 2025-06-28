CREATE TABLE `orders` (
  `order_id` int NOT NULL,
  `client_id` varchar(20) NOT NULL,
  `item` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `type` varchar(30) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `quantity` int NOT NULL DEFAULT '1',
  `unityp` float NOT NULL,
  `date` date DEFAULT NULL,
  `status` varchar(20) DEFAULT NULL,
  `insured` tinyint NOT NULL DEFAULT '1',
  `deleted` int NOT NULL DEFAULT '0',
) ENGINE=InnoDB DEFAULT CHARSET=latin1;


CREATE TABLE `patients` (
  `patient_id` int NOT NULL,
  `insurance_id` int NOT NULL,
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `insurances` (
  `id` int NOT NULL,
  `insurance` varchar(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `insurance_patients` (
  `id` int NOT NULL,
  `categorie` int NOT NULL,
  `percentage` int NOT NULL DEFAULT '100',
  `insu_id` int NOT NULL,
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `receipts` (
  `receipt_id` int NOT NULL,
  `client_id` int NOT NULL,
  `order_id` int NOT NULL,
  `receipt_date` date NOT NULL,
  `deleted` int NOT NULL DEFAULT '0',
) ENGINE=InnoDB DEFAULT CHARSET=latin1;


-- cashier_details_TM_view 

-- cashier_details_create_TM_view 

-- cashier_details_consommables_view 

CREATE TABLE `consommables` (
  `id` int NOT NULL,
  `name_consommable` text CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `type` varchar(20) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `full_desc` text CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `insured` tinyint NOT NULL DEFAULT '1',
) ENGINE=InnoDB DEFAULT CHARSET=utf8;


-- cashier_details_products_view 

CREATE TABLE `products` (
  `prod_id` int NOT NULL,
  `description` text CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `type` varchar(20) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `full_desc` text CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `insured` tinyint NOT NULL DEFAULT '1',
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- cashier_details_acts_view 

CREATE TABLE `acts` (
  `act_id` int NOT NULL,
  `act_old` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `act` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `category` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
