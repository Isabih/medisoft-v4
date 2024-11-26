<?php
///////////////////////////////////////////////query for view /////////////////////////////////

"SELECT DISTINCT evaluations_old.client_id,UUID() as 'id',insurance,chef,sex,sector,categorie,
beneficiary,insurance_code,cellule,village,famille,department_aff,TIMESTAMPDIFF(YEAR,clients.age,evaluations_old.date) AS age,
evaluations_old.date FROM evaluations_old,clients WHERE evaluations_old.client_id=clients.client_id AND 
evaluations_old.date BETWEEN '2022-08-01' AND '2022-08-30' ORDER BY evaluations_old.date ";