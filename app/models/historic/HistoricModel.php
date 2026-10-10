<?php
class HistoricModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getPatient($code)
    {
        $stmt = $this->db->prepare("
            SELECT DISTINCT 
                p.patient_id,
                p.beneficiary,
                p.insurance_code,
                p.age,
                p.sex,
                i.insurance
            FROM patients p
            LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
            LEFT JOIN insurances i ON ip.insu_id = i.id
            WHERE p.insurance_code = ? OR p.patient_id = ?
        ");
        $stmt->execute([$code, $code]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getVisits($patientId)
    {
        $stmt = $this->db->prepare("
            SELECT DISTINCT service, date
            FROM orders
            WHERE client_id = ?
            ORDER BY date DESC
        ");
        $stmt->execute([$patientId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getVitals($patientId, $date)
    {
        $stmt = $this->db->prepare("
            SELECT vital_id, value
            FROM vital_sign
            WHERE patient_id = ? AND date = ? AND vital_id IN (1,2,3,27,28,29,20,11,12,30)
            ORDER BY vital_id
        ");
        $stmt->execute([$patientId, $date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getConsultations($patientId, $date)
    {
        $stmt = $this->db->prepare("
            SELECT a.act
            FROM orders o
            JOIN acts a ON o.item = a.act_id
            WHERE o.client_id = ? AND o.date = ? AND o.type = 'consultation'
        ");
        $stmt->execute([$patientId, $date]);
        return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'act');
    }

    public function getDiagnosis($patientId, $date)
    {
        $stmt = $this->db->prepare("
            SELECT DISTINCT d.english
            FROM diag_client dc
            JOIN diags d ON dc.diag_id = d.id
            WHERE dc.client_id = ? AND dc.date = ?
            ORDER BY d.english DESC
        ");
        $stmt->execute([$patientId, $date]);
        return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'english');
    }

    public function getSecondDiagnosis($patientId, $date)
    {
        $stmt = $this->db->prepare("
            SELECT DISTINCT d.diagnostic
            FROM diag_client_s dc
            JOIN diagnostic d ON dc.diag_id = d.id
            WHERE dc.client_id = ? AND dc.date = ?
            ORDER BY d.diagnostic DESC
        ");
        $stmt->execute([$patientId, $date]);
        return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'diagnostic');
    }

    public function getPlaints($patientId, $date)
    {
        $stmt = $this->db->prepare("
            SELECT DISTINCT pl.plainte
            FROM vital_sign vs
            JOIN plaintes pl ON vs.value = pl.id
            WHERE vs.vital_id = 9 AND vs.date = ? AND vs.patient_id = ?
            ORDER BY pl.plainte DESC
        ");
        $stmt->execute([$date, $patientId]);
        return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'plainte');
    }

    public function getLabs($patientId, $date)
    {
        $resLabs = $this->db->prepare("
            SELECT 
                o.client_id, 
                o.date, 
                a.act,
                lr.pos_neg_result,
                lr.comment
            FROM orders o
            JOIN acts a ON o.item = a.act_id
            LEFT JOIN lab_results lr 
                ON lr.exam_id = o.item AND lr.client_id = o.client_id
            WHERE o.type='laboratoire' AND o.date = ? AND o.client_id = ?
        ");
        $resLabs->execute([$date, $patientId]);
        return array_column($resLabs->fetchAll(PDO::FETCH_ASSOC), 'act');
    }
    public function getMeds($patientId, $date)
    {
        $stmt = $this->db->prepare(
            "
            SELECT pr.description, o.quantity FROM orders o JOIN products pr ON o.item = pr.prod_id WHERE o.client_id = ? AND o.date = ? AND o.type = 'med'"
        );
        $stmt->execute([$patientId, $date]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $result = [];
        foreach ($rows as $r) {
            $result[] = $r['description'] . ' (' . $r['quantity'] . ')';
        }
        return $result;
    }
    public function getConsumables($patientId, $date)
    {
        $stmt = $this->db->prepare("
        SELECT DISTINCT c.name_consommable, o.quantity
        FROM orders o
        JOIN consommables c ON o.item = c.id
        WHERE o.client_id = ? AND o.date = ? AND o.type='consommable'
    ");
        $stmt->execute([$patientId, $date]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $result = [];
        foreach ($rows as $r) {
            $result[] = $r['name_consommable'] . ' (' . $r['quantity'] . ')';
        }
        return $result;
    }

    public function getActs($patientId, $date)
    {
        $stmt = $this->db->prepare("
             SELECT DISTINCT a.act, o.quantity
    FROM orders o
    JOIN acts a ON o.item = a.act_id
    WHERE o.client_id = ? AND o.date = ? AND o.type='soins'  ");
        $stmt->execute([$patientId, $date]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $result = [];
        foreach ($rows as $r) {
            $result[] = $r['act'] . ' (' . $r['quantity'] . ')';
        }
        return $result;
    }
    public function getHistoryNotes($patientId, $date)
    {
        $stmt = $this->db->prepare("
            SELECT DISTINCT note
    FROM doctors_notes
    WHERE client_id = ? AND date = ?
        ");
        $stmt->execute([$patientId, $date]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $result = [];
        foreach ($rows as $r) {
            $result[] = $r['note'];
        }
        return $result;
    }
    public function getUser($clientId, $date)
    {
        $stmt = $this->db->prepare("
        SELECT user
        FROM diag_client
        WHERE client_id = ? AND date = ?
        LIMIT 1
    ");
        $stmt->execute([$clientId, $date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) return '';

        $user = $row['user'];

        // If it's numeric, fetch fullname from users table
        if (is_numeric($user)) {
            $stmt2 = $this->db->prepare("SELECT fullname FROM users WHERE id = ?");
            $stmt2->execute([$user]);
            $userRow = $stmt2->fetch(PDO::FETCH_ASSOC);
            return $userRow ? $userRow['fullname'] : '';
        }

        // Otherwise, assume it's already a string
        return $user;
    }


    public function getHospitalisation($patientId, $date)
    {
        $stmt = $this->db->prepare("
       SELECT DISTINCT a.act, o.quantity
       FROM orders o
       JOIN acts a ON o.item = a.act_id
       WHERE o.client_id = ? AND o.date = ? AND o.type='hospitalisation'
    ");
        $stmt->execute([$patientId, $date]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $result = [];

        foreach ($rows as $ho) {
            $days = (int)$ho['quantity'];
            $result[] = " - " . htmlspecialchars($ho['act']) .
                " --- (" . ($days > 1 ? "$days days" : "$days day") . ")";
        }

        return $result;
    }
}