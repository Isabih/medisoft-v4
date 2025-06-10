<?php

function getClientInfo($code)
{
  require_once '../link2.php';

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
    CASE WHEN p.sex = 1 THEN 'M' ELSE 'F' END AS sex,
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
    JOIN upid_patients u ON p.patient_id = u.client_id
    WHERE p.patient_id LIKE :code LIMIT 1";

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
  require_once '../link2.php';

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
  $sql = "SELECT COUNT(DISTINCT client_id) as count FROM clientts WHERE service_id = $service_id AND date = '$date'";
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
  $sql = "SELECT COUNT(DISTINCT client_id) as count FROM lab_results WHERE date = '$date' AND service = $service_id";
  $result = mysqli_query($link, $sql);
  if ($result) {
    $row = mysqli_fetch_assoc($result);
    return $row['count'];
  } else {
    return 0;
  }
}