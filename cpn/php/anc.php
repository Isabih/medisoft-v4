<?php

/**
 * Fetch client identification info
 */
function getClientIdentification($client_id)
{
    require_once __DIR__ . '/../../link2.php';
    $db = new Database();
    $pdo = $db->connect();

    $sql = "
        SELECT 
            p.beneficiary,
            p.age,
            p.tel,
            v.village      AS village,
            c.cell         AS cellule,
            s.sector       AS sector,
            d.district     AS district
        FROM patients p
        LEFT JOIN villages v 
            ON v.village_id = p.village
        LEFT JOIN cells_client c 
            ON c.cell_id = p.cellule
        LEFT JOIN sectors_client s 
            ON s.sector_id = p.sector
        LEFT JOIN districts_client d 
            ON d.district_id = p.district
        WHERE p.patient_id = :client_id
        LIMIT 1
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':client_id' => $client_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row ?: [];
}


/**
 * Fetch address info (hospital, hc, hp)
 */
function getAddress()
{
    require_once __DIR__ . '/../../link2.php';
    $db = new Database();
    $pdo = $db->connect();

    $sql = "SELECT hospital, hc FROM address LIMIT 1";
    $stmt = $pdo->query($sql);

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

/**
 * Fetch obstetric history
 */
function getObstetricHistory($client_id)
{
    require_once __DIR__ . '/../../link2.php';
    $db = new Database();
    $pdo = $db->connect();

    $sql = "SELECT gravida, term_deliveries, premature_deliveries, abortions, living_children 
            FROM cpns
            WHERE client_id = :client_id
            LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':client_id' => $client_id]);

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

/**
 * Fetch clinical consideration values (general yes/no)
 */
function getClinicalConsideration($client_id, $column)
{
    require_once __DIR__ . '/../../link2.php';
    $db = new Database();
    $pdo = $db->connect();

    // Check column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM cpns_2");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array($column, $columns)) {
        throw new Exception("Invalid column: $column");
    }

    $sql = "SELECT $column FROM cpns_2 WHERE client_id = :client_id LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':client_id' => $client_id]);

    return $stmt->fetchColumn() ?: '';
}

/**
 * Fetch consultation visits
 */
function getConsultations($client_id, $date = null)
{
    require_once __DIR__ . '/../../link2.php';
    $db = new Database();
    $pdo = $db->connect();

    // Map vital_id → alias
    $vitalMap = [
        2 => 'height',
        3 => 'weight',
        1 => 'bmi',
        11 => 'systolic',
        12 => 'diastolic',
        29 => 'temperature',
        27 => 'muac'
    ];

    $sql = "
        SELECT vs.date, vs.vital_id, vs.value
        FROM vital_sign vs
        INNER JOIN vital v ON v.vital_id = vs.vital_id
        WHERE vs.patient_id = :client_id
          AND vs.vital_id IN (1,2,3,11,12,27,29)
    ";

    $params = [':client_id' => $client_id];

    if ($date) {
        $sql .= " AND vs.date = :date";
        $params[':date'] = $date;
    }

    $sql .= " ORDER BY vs.date ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $consultations = [];
    foreach ($rows as $row) {
        $d = $row['date'];
        $vid = (int) $row['vital_id'];
        $value = $row['value'];

        if (!isset($consultations[$d])) {
            $consultations[$d] = [
                'date' => $d,
                'height' => null,
                'weight' => null,
                'bmi' => null,
                'systolic' => null,
                'diastolic' => null,
                'temperature' => null,
                'muac' => null,
            ];
        }

        if (isset($vitalMap[$vid])) {
            $consultations[$d][$vitalMap[$vid]] = is_numeric($value) ? (float) $value : $value;
        }
    }

    // Auto-calc BMI if missing
    foreach ($consultations as &$c) {
        if (
            (empty($c['bmi']) || $c['bmi'] == 0) &&
            !empty($c['weight']) &&
            !empty($c['height'])
        ) {
            // convert cm → m
            $heightMeters = $c['height'] > 10 ? $c['height'] / 100 : $c['height'];
            if ($heightMeters > 0) {
                $c['bmi'] = round($c['weight'] / ($heightMeters * $heightMeters), 1);
            }
        }
    }

    $consultations = array_values($consultations);

    return $date ? ($consultations[0] ?? null) : $consultations;
}
/**
 * Fetch health education items
 */
function getHealthEducationItems($client_id)
{
    require_once __DIR__ . '/../../link2.php';
    $db = new Database();
    $pdo = $db->connect();
    $stmtContact = $pdo->prepare("SELECT contact FROM cpns_2 WHERE client_id = :client_id");
    $stmtContact->execute([':client_id' => $client_id]);
    $contactRow = $stmtContact->fetch(PDO::FETCH_ASSOC);
    $contactValue = $contactRow ? $contactRow['contact'] : 'N/A';

    $sql = "SELECT item, value FROM health_education WHERE client_id = :client_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':client_id' => $client_id]);

    $results = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    // Convert 1/0 to Yes/No
    foreach ($results as &$row) {
        $row['value'] = $row['value'] == 1 ? 'Yes' : 'No';
    }

    return $results;
}



