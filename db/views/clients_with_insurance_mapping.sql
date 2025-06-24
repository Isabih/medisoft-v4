CREATE OR REPLACE VIEW clients_with_insurance_mapping AS
WITH ranked_clients AS (
    SELECT
        cl.*,
        i.id AS insurance_id,

        ip.id AS raw_ip_id,
        ip.categorie AS ip_categorie,
        ip.percentage AS ip_percentage,
        ip.insu_id,

        -- Compute resolved categorie
        CASE
            WHEN cl.categorie = '' THEN 100
            WHEN cl.categorie REGEXP '^[0-9]+$' THEN cl.categorie
            ELSE 100
        END AS resolved_categorie,

        -- Assign insurance_patient_id based on insurance_id and insu_id logic
        CASE
            WHEN cl.insurance = 'PRIVE' THEN 62
            WHEN cl.insurance = 'SAVE THE CHILDREN' THEN 60
            WHEN cl.insurance = 'SAVE THE CHILDREN' THEN 61
            WHEN cl.insurance = 'RSSB' AND cl.categorie = 15 THEN 6
            WHEN cl.insurance = 'MMI' AND cl.categorie = 15 THEN 9
            WHEN cl.insurance ='PRIME' AND cl.categorie IN ('10', '15', '20', '25', '25', '100') THEN 
                CASE
                    WHEN cl.categorie = '10' THEN 11
                    WHEN cl.categorie = '15' THEN 12
                    WHEN cl.categorie = '20' THEN 13
                    WHEN cl.categorie = '25' THEN 14
                    WHEN cl.categorie = '100' THEN 15 
                    ELSE NULL
                END                
            WHEN cl.insurance ='UBF' AND cl.categorie IN ('10', '15', '20', '25', '25', '100') THEN 
                CASE
                    WHEN cl.categorie = '10' THEN 18
                    WHEN cl.categorie = '15' THEN 19
                    WHEN cl.categorie = '20' THEN 20
                    WHEN cl.categorie = '25' THEN 21
                    WHEN cl.categorie = '100' THEN 22 
                    ELSE NULL
                END                
            WHEN cl.insurance ='EDEN CARE' AND cl.categorie IN ('10', '15', '20', '25', '25', '100') THEN 
                CASE
                    WHEN cl.categorie = '10' THEN 25
                    WHEN cl.categorie = '15' THEN 26
                    WHEN cl.categorie = '20' THEN 27
                    WHEN cl.categorie = '25' THEN 28
                    WHEN cl.categorie = '100' THEN 29 
                    ELSE NULL
                END               
            WHEN cl.insurance ='UR' AND cl.categorie IN ('10', '15', '20', '25', '25', '100') THEN 
                CASE
                    WHEN cl.categorie = '10' THEN 34
                    WHEN cl.categorie = '15' THEN 35
                    WHEN cl.categorie = '20' THEN 36
                    WHEN cl.categorie = '25' THEN 37
                    WHEN cl.categorie = '100' THEN 38 
                    ELSE NULL
                END               
            WHEN cl.insurance ='SANLAM' AND cl.categorie IN ('10', '15', '20', '25', '25', '100') THEN 
                CASE
                    WHEN cl.categorie = '10' THEN 41
                    WHEN cl.categorie = '15' THEN 42
                    WHEN cl.categorie = '20' THEN 43
                    WHEN cl.categorie = '25' THEN 44
                    WHEN cl.categorie = '100' THEN 45 
                    ELSE NULL

                END               
            WHEN cl.insurance ='RADIANT' AND cl.categorie IN ('10', '15', '20', '25', '25', '100') THEN 
                CASE
                    WHEN cl.categorie = '10' THEN 48
                    WHEN cl.categorie = '15' THEN 49
                    WHEN cl.categorie = '20' THEN 50
                    WHEN cl.categorie = '25' THEN 51
                    WHEN cl.categorie = '100' THEN 52 
                    ELSE NULL

                END               
            WHEN cl.insurance = i.insurance AND i.id = ip.insu_id AND i.id = 1 AND ip.insu_id IN (1,2,3) AND ip.categorie = 
                CASE
                    WHEN cl.categorie REGEXP '^[0-9]+$' THEN cl.categorie
                    ELSE NULL
                END THEN ip.id
            WHEN cl.insurance = i.insurance AND i.id = ip.insu_id AND ip.percentage = 
                CASE
                    WHEN cl.categorie = '' THEN 100
                    WHEN cl.categorie REGEXP '^[0-9]+$' THEN cl.categorie
                    ELSE 100
                END THEN ip.id
            ELSE NULL
        END AS insurance_patient_id,

        ROW_NUMBER() OVER (
            PARTITION BY
                CASE
                    WHEN cl.insurance = 'MUSA' THEN CONCAT_WS('-', cl.insurance, cl.beneficiary, cl.chef, cl.age, cl.sex, cl.tel, cl.nida)
                    ELSE cl.client_id
                END
            ORDER BY cl.client_id
        ) AS rn

    FROM clients cl
    LEFT JOIN insurances i ON cl.insurance = i.insurance
    LEFT JOIN insurance_patients ip ON i.id = ip.insu_id
)

SELECT
  client_id,
  nida,
  insurance,
  insurance_code,
  categorie,
  famille,
  chef,
  beneficiary,
  serie,
  adherent,
  department_aff,
  age,
  sex,
  tel,
  num_affiliation,
  disability,
  prisoner,
  section,
  district,
  sector,
  cellule,
  village,
  transfered,
  insurance_id,
  insurance_patient_id,
  ip_categorie,
  ip_percentage
FROM ranked_clients
WHERE rn = 1;
