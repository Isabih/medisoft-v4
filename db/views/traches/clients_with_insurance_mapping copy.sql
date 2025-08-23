
DROP VIEW IF EXISTS clients_with_insurance_mapping;


CREATE VIEW clients_with_insurance_mapping
AS
  SELECT
    cl.client_id,
    cl.nida,
    cl.insurance,
    cl.insurance_code,
    cl.categorie,
    cl.famille,
    cl.chef,
    cl.beneficiary,
    cl.serie,
    cl.adherent,
    cl.department_aff,
    cl.age,
    cl.sex,
    cl.tel,
    cl.num_affiliation,
    cl.disability,
    cl.prisoner,
    cl.section,
    cl.district,
    cl.sector,
    cl.cellule,
    cl.village,
    cl.transfered,
    i.id AS insurance_id,
    ip.id AS insurance_patient_id,
    ip.categorie AS ip_categorie,
    ip.percentage AS ip_percentage
  FROM clients cl
    LEFT JOIN insurances i ON cl.insurance = i.insurance
    LEFT JOIN insurance_patients ip
    ON (
        cl.insurance = 'MUSA'
      AND i.id = ip.insu_id
      AND (
            CASE
                WHEN cl.categorie REGEXP '^[0-9]+$' AND cl.categorie NOT IN ('1','2','3') THEN 2
                WHEN cl.categorie REGEXP '^[0-9]+$' THEN cl.categorie
                ELSE NULL
            END
        ) = ip.categorie
    )
      OR (
        cl.insurance != 'MUSA'
      AND i.id = ip.insu_id
      AND (
            CASE
                WHEN cl.categorie = '' THEN 100
                WHEN cl.categorie REGEXP '^[0-9]+$' THEN cl.categorie
                ELSE 100
            END
        ) = ip.percentage
    );


