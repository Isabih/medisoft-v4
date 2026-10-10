<?php
require_once __DIR__ . '/../models/Ebuzima.php';

class EbuzimaController
{
  private $ebuzima;

  public function __construct()
  {
    $this->ebuzima = new Ebuzima();
  }

  public function addPatient()
  {
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
      $data = [
        'upid' => $_POST['upid'],
        'district' => $_POST['district'],
        'sector' => $_POST['sector'],
        'cellule' => $_POST['cellule'],
        'village' => $_POST['village'],
        'identification_type' => $_POST['identification_type'],
        'identification_number' => $_POST['identification_number'],
        'first_name' => $_POST['first_name'],
        'middle_name' => $_POST['middle_name'],
        'last_name' => $_POST['last_name'],
        'gender' => $_POST['gender'],
        'blood_group' => $_POST['blood_group'],
        'dob' => htmlspecialchars($_POST["y"] . "-" . $_POST["m"] . "-" . $_POST["d"]),
        'insured' => $_POST['insured'],
        'insurance_provider' => $_POST['insurance_provider'],
        'insurance_number' => $_POST['insurance_number'],
        'main_insured' => $_POST['main_insured'],
        'main_insured_id_number' => $_POST['main_insured_id_number'],
        'primary_phone_number' => $_POST['primary_phone_number'],
        'secondary_phone_number' => $_POST['secondary_phone_number'],
        'email' => $_POST['email'],
        'patient_occupation' => $_POST['patient_occupation'],
        'patient_religion' => $_POST['patient_religion'],
        'is_main_insurer' => $_POST['is_main_insurer'],
        'date' => $_POST['date'],
        'user_id' => $_POST['user_id'],
        'orientation' =>$_POST["orientation"],
        'priority' =>$_POST["priority"],
      ];

      // $data = [];
      // foreach ($required_fields as $field) {
      //   $data[$field] = isset($_POST[$field]) ? trim($_POST[$field]) : null;
      // }

      // if (empty($data['upid']) || empty($data['first_name']) || empty($data['gender']) || empty($data['date'])) {
      //   echo "<div class='alert alert-danger'>Error: Missing required fields.</div>";
      //   return;
      // }

      $client_id = $this->ebuzima->insertPatient($data);
      if ($client_id) {
        $this->ebuzima->insertOrientation($client_id, $data['orientation'], $data['priority'], $data['date']);
        $date = date("Y-m-d");
        header("Location: ../../details.php?code1=$client_id&date=$date");
        exit();
      } else {
        echo "<div class='alert alert-danger'>Error inserting data!</div>";
      }
    }
  }
}

// Handle request
$controller = new EbuzimaController();
$controller->addPatient();
