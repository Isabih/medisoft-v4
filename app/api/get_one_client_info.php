<?php
error_reporting(1 | 0);
// ini_set('display_errors', 1);

function getClientInfo($code)
{
  require_once  __DIR__ . '/../../link2.php';

  try {
    $db = new Database();
    $conn = $db->connect();

    $sql = "SELECT 
    p.nida,
    p.patient_id AS client_id,
    p.beneficiary,
    p.insurance_code,
    p.age,
    CASE 
      WHEN DATEDIFF(CURDATE(), p.age) <= 7 THEN 'Yellow'
      WHEN DATEDIFF(CURDATE(), p.age) > 7 AND TIMESTAMPDIFF(MONTH, p.age, CURDATE()) < 2 THEN 'Red'
      WHEN TIMESTAMPDIFF(YEAR, p.age, CURDATE()) < 5 THEN 'White'
      ELSE 'Adult'
    END AS age_group,
    CASE WHEN p.sex = 1 THEN 'M' WHEN p.sex = 2 THEN 'F' ELSE NULL END AS sex,
    p.tel,
    i.id AS insu_id,
    i.insurance,
    u.upid,
    s.service,
    CASE WHEN p.prisoner = 1 THEN 'Yes' ELSE 'No' END AS prisoner,
    CASE WHEN p.disability = 1 THEN 'Yes' ELSE 'No' END AS disability,
    c.service_id,
    dc.district,
    cc.cell,
    sc.sector,
    v.village,
    c.user_id,
    c.date
    FROM clientts c
    LEFT JOIN patients p ON c.client_id = p.patient_id
    LEFT JOIN insurances i ON p.insurance_id = i.id
    LEFT JOIN districts_client dc ON p.district = dc.district_id
    LEFT JOIN sectors_client sc ON p.sector = sc.sector_id
    LEFT JOIN cells_client cc ON p.cellule = cc.cell_id
    LEFT JOIN villages v ON p.village = v.village_id
    LEFT JOIN services s ON c.service_id = s.id
    LEFT JOIN upid_patients u ON p.patient_id = u.client_id

    WHERE p.patient_id = :code LIMIT 1";

    $stmt = $conn->prepare($sql);
    $searchTerm = "$code%";
    $stmt->bindParam(':code', $searchTerm, PDO::PARAM_STR);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC);
  } catch (PDOException $e) {
    return ["error" => "DB error: " . $e->getMessage()];
  }
}

function getClientService($code, $date)
{
  require_once  __DIR__ . '/../../link2.php';

  try {
    $db = new Database();
    $conn = $db->connect();

    $sql = "SELECT DISTINCT s.service FROM clientts c
            LEFT JOIN services s ON c.service_id = s.id
            LEFT JOIN patients p ON c.client_id = p.patient_id
            LEFT JOIN orders o ON o.date = c.date
            WHERE p.patient_id = :code AND c.date = :date";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
      ':code' => $code,
      ':date' => $date
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  } catch (PDOException $e) {
    return ["error" => "DB error: " . $e->getMessage()];
  }
}

function not_completed($link, $date, $service_id)
{
  $sql = "SELECT COUNT(DISTINCT client_id) as count FROM clientts WHERE service_id = $service_id AND date = '$date' AND token_end IS NULL";
  $result = mysqli_query($link, $sql);
  if ($result) {
    $row = mysqli_fetch_assoc($result);
    return $row['count'];
  } else {
    return 0;
  }
}

// Function to get the number of patients with lab results
function getLabResultsCount($link, $date, $service_id)
{
  $sql = "SELECT COUNT(DISTINCT lr.client_id) as count 
  FROM lab_results lr 
  INNER JOIN clientts c ON lr.client_id = c.client_id
  WHERE lr.date = '$date' AND c.service_id = $service_id AND c.token_end IS NULL";
  $result = mysqli_query($link, $sql);
  if ($result) {
    $row = mysqli_fetch_assoc($result);
    return $row['count'];
  } else {
    return 0;
  }
}

function getClientsWithDiagnosis($link, $client_id)
{
  $client_id = intval($client_id); // Prevent SQL injection

  $sql = "SELECT DISTINCT 
            CASE value 
              WHEN 1 THEN 'Asthma' 
              WHEN 2 THEN 'Diabetes' 
              WHEN 3 THEN 'Heart Failure' 
              WHEN 4 THEN 'Hypertension' 
              ELSE 'Other' 
            END AS diagnosis 
          FROM ncds 
          WHERE client_id = $client_id 
            AND vitael_id = 19";

  $result = mysqli_query($link, $sql);

  $diagnoses = [];
  if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
      $diagnoses[] = $row['diagnosis'];
    }
  }

  return $diagnoses;
}

function getClientPlaint($link, $client_id, $table, $column, $values = [], $date = null, $id)
{
  $client_id = intval($client_id); // prevent injection
  $date = mysqli_real_escape_string($link, $date); // escape date
  $column = mysqli_real_escape_string($link, $column); // escape column name
  $table = mysqli_real_escape_string($link, $table); // escape table name

  if (!is_array($values) || empty($values)) {
    return 0; // nothing to check
  }

  // Filter and implode integer values only
  $safe_values = array_map('intval', $values);
  $in_clause = implode(',', $safe_values);

  $sql = "SELECT COUNT(DISTINCT $id) as count FROM `$table` WHERE $id = $client_id AND `$column` IN ($in_clause) AND `date` = '$date'";

  $result = mysqli_query($link, $sql);

  if ($result) {
    $row = mysqli_fetch_assoc($result);
    return $row['count'];
  } else {
    return 0;
  }
}

function getGreatestMois($link, $client_id)
{
  $client_id = intval($client_id); // prevent SQL injection
  // $date = mysqli_real_escape_string($link, $date); // escape input AND `date` = '$date'

  $sql = "SELECT MAX(mois) as max_mois FROM `ncds` WHERE client_id = $client_id AND `mois` != 99";

  $result = mysqli_query($link, $sql);

  if ($result && $row = mysqli_fetch_assoc($result)) {
    return $row['max_mois'] !== null ? intval($row['max_mois']) : null;
  }

  return null;
}

function getNurseByDiagnostic($client_id)
{
  require_once  __DIR__ . '/../../link2.php';

  try {
    $db = new Database();
    $conn = $db->connect();

    // a name of the nurse who has worked with this client
    $sql = "SELECT DISTINCT user FROM diag_client WHERE client_id = :client_id AND user IS NOT NULL";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result) {
      return $result['user'];
    }
    return null; // No nurse found
  } catch (PDOException $e) {
    return ["error" => "DB error: " . $e->getMessage()];
  }
}

function getNurseByDiagnosticID($client_id)
{
  require_once  __DIR__ . '/../../link2.php';

  try {
    $db = new Database();
    $conn = $db->connect();

    // a name of the nurse who has worked with this client
    $sql = "SELECT id FROM diag_client dc
    LEFT JOIN users u ON dc.user = u.fullname
    WHERE client_id = :client_id AND user IS NOT NULL";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result) {
      return $result['user'];
    }
    return null; // No nurse found
  } catch (PDOException $e) {
    return ["error" => "DB error: " . $e->getMessage()];
  }
}

function getOffline()
{
  require_once  __DIR__ . '/../../link2.php';

  try {
    $db = new Database();
    $conn = $db->connect();

    $sql = "SELECT offline FROM address";
    $stmt = $conn->prepare($sql);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC);
  } catch (PDOException $e) {
    return ["error" => "DB error: " . $e->getMessage()];
  }
}

function patient_dette($date1, $code) //show cash in dettes
{
  include(__DIR__ . '/../../link1.php');
  $gtotal = 0;
  $products = "SELECT SUM(reste) AS total_dette FROM dettes2 WHERE  date ='$date1' AND client_id =  $code";
  $retval = mysqli_query($con, $products);
  if (! $retval) {
    die('Could not get data: ' . mysqli_error($con));
  }
  while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
    $total_dettes = $row['total_dette'];
  }
  $_SESSION['tdette'] = $total_dettes;
  return $total_dettes;
} //end of show cash in dettes  

function isPatientDischarge($patient_id, $date)
{
  require_once  __DIR__ . '/../../link2.php';
  $database = new Database();
  $pdo = $database->connect();


  $stmt = $pdo->prepare("SELECT anc_discharge_id, status
        FROM anc_discharge
        WHERE patient_id = ? AND discharge_date = ?
        ORDER BY created_at DESC
        LIMIT 1
    ");

  $stmt->execute([$patient_id , $date]);

  $result = $stmt->fetch(PDO::FETCH_ASSOC);

  if ($result && $result['status'] === 'Discharged') {
    return true;
  } else {
    return false;
  }
}
