<?php
require_once __DIR__ . '/../../link2.php';

class EncounterModel
{
    private $conn;

    public function __construct()
    {
        $db = new Database();
        $this->conn = $db->connect();
    }

    public function getEncounterData($date, $client_id)
    {
        $sql = "SELECT 
                em.encount_id AS main_encount_id,
                em.upid,
                em.client_id,
                em.date AS main_date,
                ep.encount_id AS med_encount_id,
                ep.source_id,
                'Prescription Encounter' AS main_display,
                'Medication' AS display,
                'Medications Orders' AS div_display,
                o.item,
                o.time AS order_time,
                o.user,
                CONCAT(
                    pr.full_desc, ' || ',
                    COALESCE(p.posologie, ''), ' || ',
                    IF(p.duration IS NOT NULL, CONCAT(p.duration, ' days'), ''), ' || ',
                    o.quantity
                ) AS full_description,
                pr.code
            FROM encounter_main em
            INNER JOIN encounter_patients ep ON ep.client_id = em.client_id AND ep.date = em.date AND ep.type = 'medicine'
            INNER JOIN orders o ON o.order_id = ep.source_id AND o.client_id = em.client_id AND o.date = em.date AND o.type = 'med'
            LEFT JOIN posologies p ON p.order_id = ep.source_id 
            LEFT JOIN products pr ON pr.prod_id = o.item
            WHERE em.rhie_status = 2 AND o.deleted = 0
            AND em.type = 'encountermedicine' AND em.date = '$date' AND em.client_id = $client_id
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDiagEncounterData($date, $client_id)
    {
        $sql = "SELECT 
            em.encount_id AS main_encount_id,
            em.upid,
            em.client_id,
            em.date AS main_date,
            ep.encount_id AS med_encount_id,
            ep.source_id,
            'Consultation Encounter' AS main_display,
            'Diagnostic' AS display,
            'Diagnostic' AS div_display,
            d.english AS full_description,
            dc.time AS order_time,
            dc.user AS user,
            'Diag-000' AS code
            FROM encounter_main em
            INNER JOIN encounter_patients ep ON ep.client_id = em.client_id AND ep.date = em.date AND ep.type = 'diagnostic'
            INNER JOIN diag_client dc ON dc.id = ep.source_id AND dc.client_id = em.client_id AND dc.date = em.date
            LEFT JOIN diags d ON dc.diag_id = d.id 
            WHERE ep.rhie_status = 2 AND dc.deleted = 0
            AND em.type = 'consultation' AND em.date = '$date' AND em.client_id = $client_id
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public function getPlaintEncounterData($date, $client_id)
    {
        $sql = "SELECT 
            em.encount_id AS main_encount_id,
            em.upid,
            em.client_id,
            em.date AS main_date,
            ep.encount_id AS med_encount_id,
            ep.source_id,
            'Consultation Encounter' AS main_display,
            'Chief Complaint' AS display,
            'Chief Complaint' AS div_display,
            pl.plainte AS full_description,
            evo.time AS order_time,
            evo.user_id AS user,
            'Complaint-000' AS code
        FROM (
            SELECT *,
                ROW_NUMBER() OVER (PARTITION BY value, date ORDER BY id ASC) AS rn
            FROM evaluations_old
            WHERE indicator_id = 9
        ) AS evo
        INNER JOIN encounter_patients ep ON ep.source_id = evo.id AND ep.client_id = evo.client_id AND ep.date = evo.date AND ep.type = 'plaint_eval_old' AND ep.rhie_status = 2
        INNER JOIN encounter_main em ON em.client_id = evo.client_id 
            AND em.date = evo.date AND em.type = 'consultation'
        LEFT JOIN plaintes pl ON pl.id = evo.value
        WHERE rn = 1 AND em.date = '$date' AND em.client_id = $client_id;

        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getVitalEncounterData($date, $client_id)
    {
        $sql = "SELECT
            em.encount_id AS main_encount_id,
            em.upid,
            em.client_id,
            em.date AS main_date,
            ep.encount_id AS med_encount_id,
            ep.source_id,
            'Vital Sign Encounter' AS main_display,
            'Vital Sign' AS display,
            'Vital Sign' AS div_display,
            po.indicators AS full_description,
            CASE 
                WHEN evo.indicator_id = 45 THEN evo.comment 
                ELSE evo.value 
            END AS result,
            evo.time AS order_time,
            evo.user_id AS user,
            'Vital-000' AS code
        FROM encounter_main em
        INNER JOIN encounter_patients ep 
            ON ep.client_id = em.client_id 
            AND ep.date = em.date 
            AND ep.type = 'vital_eval_old'
        INNER JOIN evaluations_old evo 
            ON evo.id = ep.source_id 
            AND evo.client_id = em.client_id 
            AND evo.date = em.date
        LEFT JOIN pcm_old po 
            ON evo.indicator_id = po.id
        WHERE ep.rhie_status = 2 AND em.type = 'encountervital' AND em.date = '$date' AND em.client_id = $client_id;

        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getLaboEncounterData($date, $client_id)
    {
        $sql = "SELECT
            em.encount_id AS main_encount_id,
            em.upid,
            em.client_id,
            em.date AS main_date,
            ep.encount_id AS med_encount_id,
            ep.source_id,
            'Lab Result Encounter' AS main_display,
            'Lab Result' AS display,
            'Lab Result' AS div_display,
            a.act AS full_description,
            CASE WHEN lr.pos_neg_result = '1' THEN 'Positif' 
            WHEN lr.pos_neg_result = '3' THEN 'Negatif'  
            ELSE lr.comment END AS result, 
            lr.time AS order_time,
            lr.lab_tech AS user,
            'Lab-000' AS code
            FROM encounter_main em
            INNER JOIN encounter_patients ep ON ep.client_id = em.client_id AND ep.date = em.date AND ep.type = 'lab'
            INNER JOIN lab_results lr ON lr.test_id = ep.source_id AND lr.client_id = em.client_id AND lr.date = em.date
            LEFT JOIN acts a ON lr.exam_id = a.act_id
            WHERE ep.rhie_status = 2 AND lr.deleted = 0
            AND em.type = 'encounterlabo' AND em.date = '$date' AND em.client_id = $client_id

        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
