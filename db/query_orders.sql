SELECT * FROM `orders` WHERE `date`>='2025-01-01' ORDER BY `orders`.`date` ASC

SELECT DISTINCT client_id FROM `orders` WHERE `date`>='2025-01-01' ORDER BY `orders`.`client_id` ASC

-- orders vs upids matching
SELECT * 
FROM orders o  
WHERE o.date >= '2025-01-01' AND o.client_id = 7531 ORDER BY o.client_id ASC;

-- orders vs upids matching
SELECT DISTINCT o.client_id 
FROM orders o JOIN upids u ON o.client_id = u.client_id 
WHERE o.date >= '2025-01-01' ORDER BY o.client_id ASC;

-- orders vs encounters matching
SELECT DISTINCT o.client_id 
FROM orders o JOIN encounters e ON o.client_id = e.client_id 
WHERE o.date >= '2025-01-01' ORDER BY o.client_id ASC;

-- client in orders but not in upids
SELECT DISTINCT o.client_id
FROM orders o
LEFT JOIN upids u ON o.client_id = u.client_id
WHERE u.client_id IS NULL AND o.date >= '2025-01-01'
ORDER BY o.client_id ASC;

-- client in orders but not in encounters
SELECT DISTINCT o.client_id
FROM orders o
LEFT JOIN encounters e ON o.client_id = e.client_id
WHERE e.client_id IS NULL AND o.date >= '2025-01-01'
ORDER BY o.client_id ASC;

-- orders vs upids (how many upid found)
SELECT DISTINCT u.upid FROM orders o JOIN upids u ON o.client_id = u.client_id 
WHERE o.date >= '2025-01-01' ORDER BY u.upid ASC;
