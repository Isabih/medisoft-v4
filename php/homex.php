<?php
session_start();
if (!$_SESSION['name']) {
  header("Location: login.php");
  exit;
}

include __DIR__ . '/link.php';
include __DIR__ . '/encounters/hie_credential.php';

if (isset($_GET['action'])) {
  $action = $_GET['action'];
  $query = trim(mysqli_real_escape_string($link, $_GET['q'] ?? ''));

  // 🔹 Fetch from database
  if ($action === 'fetch_suggestions') {
    $sql = "SELECT c.nida, c.district, c.section AS sector, c.cellule AS cell, 
					c.insurance, c.chef AS family_head, c.beneficiary, 
					u.upid, c.age, c.tel, c.client_id
				FROM patients c
				LEFT JOIN upids u ON u.client_id = c.patient_id
				WHERE c.nida LIKE '%$query%' OR c.beneficiary LIKE '%$query%' 
				LIMIT 10";

    $result = mysqli_query($link, $sql);
    $suggestions = [];

    if ($result && mysqli_num_rows($result) > 0) {
      while ($row = mysqli_fetch_assoc($result)) {
        $dob = !empty($row['age']) ? date("Y-m-d", strtotime($row['age'])) : '';

        $suggestions[] = [
          'nida' => $row['nida'],
          'name' => $row['beneficiary'] . ' ' . $row['family_head'],
          'full_name' => $row['beneficiary'],
          'district' => $row['district'],
          'sector' => $row['sector'],
          'cell' => $row['cell'],
          'insurance' => $row['insurance'],
          'chef' => $row['family_head'],
          'dob' => $dob,
          'upid' => $row['upid'],
          'tel' => $row['tel'],
          'code' => $row['patient_id'],
          'status' => 'found'
        ];
      }
    }

    echo json_encode($suggestions);
    exit;
  }

  // 🔹 Fetch from API if not found in DB
  if ($action === 'fetch_from_api') {
    include __DIR__ . '/link.php';
    $result = $link->query("SELECT MAX(client_id) AS last_id FROM patients");
    $row = $result->fetch_assoc();
    $lastId = $row['last_id'] ?? 0;
    $nextId = $lastId + 1;
    $temp = "TP" . $datePart . formatNumberTemp($nextId);
    // $url_for_testing = "http://197.243.24.138:5001";
    $official_url = "https://devhie.moh.gov.rw:5000";

    // $password_for_testing = "medisoft@hie2024";
    $official_password = "Medisoft@hie2025";

    // $username_for_testing = "medisoft";
    $official_username = "MRS_MEDISOFT";

    // $hie_url = $url_for_testing;
    $hie_url = $official_url;

    // $hie_password = $password_for_testing;
    $hie_password = $official_password;

    // $hie_username = $username_for_testing;
    $hie_username = $official_username;

    $username = $hie_username;
    $password = $hie_password;
    $url = $hie_url . '/api/v1/citizens/getCitizen';

    $result = $link->query("SELECT fosaid FROM address WHERE address_id = 1");
    $fid = $result->fetch_assoc()['fosaid'];
    $fosaid = formatNumber($fid);
    $documentType = (strlen($query) == 16) ? "NID" : "TEMP";

    $data = json_encode([
      "documentType" => $documentType,
      "documentNumber" => $query,
      "fosaid" => $fosaid
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
    curl_setopt($ch, CURLOPT_USERPWD, "$username:$password");
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
      'Content-Type: application/json',
      'Content-Length: ' . strlen($data)
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    // 🔹 Debugging API Response
    file_put_contents("api_debug.log", "API Response: " . $response . "\n", FILE_APPEND);

    // Handle API errors
    if ($httpCode != 200 || empty($response)) {
      echo json_encode([
        'status' => 'error',
        'message' => "API Request Failed: HTTP Code $httpCode. Error: $curlError",
        'raw_response' => htmlentities($response)
      ]);
      exit;
    }

    $apiResult = json_decode($response, true);
    if (!$apiResult || json_last_error() !== JSON_ERROR_NONE) {
      echo json_encode([
        'status' => 'error',
        'message' => 'Invalid JSON response: ' . json_last_error_msg(),
        'raw_response' => htmlentities($response)
      ]);
      exit;
    }

    if ($apiResult['status'] === 'ok') {
      $apiData = $apiResult['data'];
      $dob = !empty($apiData['dateOfBirth']) ? date("Y-m-d", strtotime($apiData['dateOfBirth'])) : '';

      echo json_encode([
        'status' => 'ok',
        'nida' => $apiData['documentNumber'],
        'name' => $apiData['surName'] . ' ' . $apiData['postNames'],
        'full_name' => $apiData['surName'] . ' ' . $apiData['postNames'],
        'district' => $apiData['domicileDistrict'],
        'sector' => $apiData['domicileSector'],
        'cell' => $apiData['domicileCell'],
        'insurance' => '',
        'chef' => $apiData['fatherName'],
        'dob' => $dob,
        'upid' => $apiData['upi']
      ]);
      exit;
    }
  }
}

$usr = $_SESSION['name'];
$select_query = "SELECT * FROM users WHERE fullname='$usr'";
$select_query_run = mysqli_query($link, $select_query);
if ($select_query_run) {
  if (mysqli_num_rows($select_query_run) > 0) {
    $row = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC);
    $use_id = $row['id'];
    $fullname = $row['fullname'];
    $post = $row['post'];
    $username = $row['username'];
    $password = $row['password'];
    $levels = $row['levels'];
  } else {
    die('Error in the SELECT query' . mysqli_error($link));
  }
}

//////////////////////////////////////Inventory////////////////////////////////////////////////////
$user = $use_id;
$datei = date('Y-m-d');
$mf = date('m', strtotime($datei));
$de = date('d', strtotime($datei));
$lastde = date('t', strtotime($datei));

//the day to execute the code or to insert
if ($de == 01) {

  $previous_date = date("Y-m-d", strtotime('-1 month', strtotime($datei)));
  $previous_month = date('m', strtotime($previous_date));
  $previous_year = date('Y', strtotime($previous_date));
  $previous_days = cal_days_in_month(CAL_GREGORIAN, $previous_month, $previous_year);
  $my_desire_date = date('' . $previous_year . '-' . $previous_month . '-' . $previous_days . '');

  //date adjustment test
  // echo "date of :".$datei."\n its previous_date :".$previous_date."\n my_desired_date:".$my_desire_date; 

  // inserting here
  $qry = "SELECT DISTINCT prod_id FROM stock";
  $qry_run = mysqli_query($link, $qry);
  if (!$qry_run) {
    die("Could not Select data: " . mysqli_error($link));
  }
  while ($row = mysqli_fetch_assoc($qry_run)) {
    $prid = $row['prod_id'];
    $qr = "SELECT * FROM stock WHERE prod_id=$prid ORDER BY stock_id DESC LIMIT 1";
    $qr_run = mysqli_query($link, $qr);
    if (!$qr_run) {
      die("Could not Select data: " . mysqli_error($link));
    }
    while ($rw = mysqli_fetch_assoc($qr_run)) {
      $bchn = $rw['batchno'];
      $exdt = $rw['expdate'];
      $balan = $rw['balance'];

      $q = "SELECT * FROM stock WHERE prod_id=$prid AND date='$my_desire_date' AND from_to='Inventory' ORDER BY stock_id DESC";
      $qr = mysqli_query($link, $q);
      if (!$qr) {
        die("Could not Select data: " . mysqli_error($link));
      }
      if (mysqli_num_rows($qr) > 0) {
      } else {
        $iz = mysqli_query($link, "INSERT INTO stock(prod_id,date,from_to,batchno,expdate,balance,user) VALUES ($prid,'$my_desire_date','Inventory','$bchn','$exdt',$balan,$user)");
        if (! $iz) {
          die('Could not Insert data1: ' . mysqli_error($link));
        }
      }
    }
  }

  // consummables here
  $qry_con = "SELECT DISTINCT consum_id FROM stock_consum";
  $qry_con_run = mysqli_query($link, $qry_con);
  if (!$qry_con_run) {
    die("Could not Select data: " . mysqli_error($link));
  }
  while ($row = mysqli_fetch_assoc($qry_con_run)) {
    $conid = $row['consum_id'];
    $qrc = "SELECT * FROM stock_consum WHERE consum_id=$conid ORDER BY stock_id DESC LIMIT 1";
    $qrc_run = mysqli_query($link, $qrc);
    if (!$qrc_run) {
      die("Could not Select data: " . mysqli_error($link));
    }
    while ($rw = mysqli_fetch_assoc($qrc_run)) {
      $bchn = $rw['batchno'];
      $exdt = $rw['expdate'];
      $balan = $rw['balance'];

      $qc = "SELECT * FROM stock_consum WHERE consum_id=$conid AND date='$my_desire_date' AND from_to='Inventory' ORDER BY stock_id DESC";
      $qcr = mysqli_query($link, $qc);
      if (!$qcr) {
        die("Could not Select data: " . mysqli_error($link));
      }
      if (mysqli_num_rows($qcr) > 0) {
      } else {
        $izc = mysqli_query($link, "INSERT INTO stock_consum(consum_id,date,from_to,batchno,expdate,balance,user) VALUES ($conid,'$my_desire_date','Inventory','$bchn','$exdt',$balan,$user)");
        if (! $izc) {
          die('Could not Insert data1: ' . mysqli_error($link));
        }
      }
    }
  }
}

/////////////////////////////////////End-Inventory/////////////////////////////////////////////////
