
<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
// error_reporting(1|0);
 require "../../link.php";
$file = '../../scraping_old_folders/scrape/.env_ebuzima';
file_put_contents($file, '');
$date1=date('Y-m-d', strtotime("-0 day"));

$results = mysqli_query($link, "SELECT COUNT(*) AS cnt FROM clients1 WHERE upid = 0");
while ($row = mysqli_fetch_array($results)) {  
 $cnt = $row['cnt'];
}
$i=0;
$resultz = mysqli_query($link, "SELECT * FROM clients1 WHERE upid = 0");
while ($row12 = mysqli_fetch_array($resultz)) {  
  $i++;
  if($i<=$cnt){
    $cid = $row12['client_id'];
    $district = $row12['district'];
    $sector = $row12['sector'];
    $cell = $row12['cellule'];
    $village = $row12['village'];
    $date = $row12['date'];
    $identification_type = $row12['identification_type'];
    $identification_number = $row12['identification_number'];
    $first_name = $row12['first_name'];
    $middle_name = $row12['middle_name'];
    $last_name = $row12['last_name'];
    $gender = $row12['gender'];
    $blood_group = $row12['blood_group'];
    $dob = $row12['dob'];
    $insured = $row12['insured'];
    $insurance_provider = $row12['insurance_provider'];
    $insurance_number = $row12['insurance_number'];
    $main_insured = $row12['main_insured'];
    $main_insured_id_number = $row12['main_insured_id_number'];
    $primary_phone_number = $row12['primary_phone_number'];
    $secondary_phone_number = $row12['secondary_phone_number'];
    $email = $row12['email'];
    $patient_occupation = $row12['patient_occupation'];
    $patient_religion = $row12['patient_religion'];
    $is_main_insurer = $row12['is_main_insurer'];
    }
    
  $entries = array();
  $client = array(
    'CLIENT_ID' => $cid,
    'DISTRICT' => $district,
    'SECTOR' => $sector,
    'CELL' => $cell,
    'VILLAGE' => $village,
    'DATE' => $date,
    'IDENTIFICATION_TYPE' => $identification_type,
    'IDENTIFICATION_NUMBER' => $identification_number,
    'FIRST_NAME' => $first_name,
    'MIDDLE_NAME' => $middle_name,
    'LAST_NAME' => $last_name,
    'GENDER' => $gender,
    'BLOOD_GROUP' => $blood_group,
    'DOB' => $dob,
    'INSURED' => $insured,
    'INSURANCE_PROVIDER' => $insurance_provider,
    'INSURANCE_NUMBER' => $insurance_number,
    'MAIN_INSURED' => $main_insured,
    'MAIN_INSURED_ID_NUMBER' => $main_insured_id_number,
    'PRIMARY_PHONE_NUMBER' => $primary_phone_number,
    'SECONDARY_PHONE_NUMBER' => $secondary_phone_number,
    'EMAIL' => $email,
    'PATIENT_OCCUPATION' => $patient_occupation,
    'PATIENT_RELIGION' => $patient_religion,
    'IS_MAIN_INSURER' => $is_main_insurer
  );


  array_push($entries,$client);
  $jsonData = "client".$i."=".json_encode($entries)."\n";

  // Read the existing content of the .env file
  $existingData = file_get_contents('../../scraping_old_folders/scrape/.env_ebuzima');

  // Append the new JSON data to the existing content
  $updatedData = $existingData . "\n" . $jsonData;

  // Save the updated data to the file
  $file = '../../scraping_old_folders/scrape/.env_ebuzima';
  file_put_contents($file, $updatedData);
}
?>