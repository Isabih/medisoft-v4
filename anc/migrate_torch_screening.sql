-- Migration to change torch_screening from SET to ENUM(Yes,No) with NULL allowed
-- Run this query to update existing anc_general_info table

ALTER TABLE `anc_general_info` 
MODIFY COLUMN `torch_screening` ENUM('Yes','No') NULL;