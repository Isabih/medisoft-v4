

SELECT
  'P-0000' AS item_code,
  eo.comment AS item_description,
  eo.client_id,
  eo.indicator_id AS service_item_id,
  eo.date AS item_date,
  enc.time AS item_time,
  enc.service_encount_id,
  COALESCE(enc.upid, '') AS upid
FROM evaluations_old eo
  LEFT JOIN ( 
    SELECT
    client_id,
    encount_id AS service_encount_id,
    upid,
    date,
    time
  FROM encounters
  WHERE type = 'observationpaint'
    AND item_id = 9
    AND rhie_status = 3
    AND client_id = 41107 -- Use parameter instead of binding in PHP
    AND date <= '2025-03-16' -- Ensure encounters are on or before input date
    AND client_id NOT IN ( 
          SELECT client_id
    FROM encounters
    WHERE type = 'observationpaint'
      AND rhie_status = 1
      AND date <= '2025-03-16'
      )
  -- Exclude clients with observationpaint rhie_status = 1 before input date
  ORDER BY date DESC, time DESC 
    LIMIT 1 
  ) AS enc 
  ON enc.client_id = eo.client_id 
  WHERE eo.client_id = 41107  
    AND eo.date <= '2025-03-16'  -- Ensure evaluations are on or before input date
    AND LENGTH (eo.comment) > 5
-- Ensure at least 5 characters 
ORDER BY LENGTH(eo.comment) DESC
-- Prefer longer comments 
LIMIT 1;  -- Pick only the longest one
