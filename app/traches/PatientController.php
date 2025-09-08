<?php
require_once "Patient.php";

class PatientController
{
  private $patientModel;

  public function __construct()
  {
    $this->patientModel = new Patient();
  }

  public function handleRequest()
  {
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
      $data = [
        'beneficiary' => htmlspecialchars($_POST["beneficiary"]),
        'nida' => htmlspecialchars($_POST["nida"]),
        'age' => (int) $_POST["age"],
        'sex' => (int) $_POST["sex"],
        'tel' => htmlspecialchars($_POST["tel"]),
        'district' => (int) $_POST["district"],
        'sector' => (int) $_POST["sector"],
        'cellule' => (int) $_POST["cellule"],
        'village' => (int) $_POST["village"],
        'section' => (int) $_POST["section"],
        'insurance_id' => (int) $_POST["insurance_id"],
        'service_id' => (int) $_POST["service_id"],
        'insu_client_id' => htmlspecialchars($_POST["insu_client_id"]),
        'prisoner' => (int) $_POST["prisoner"],
        'disability' => (int) $_POST["disability"],
        'user_id' => 1, // Replace with logged-in user ID
        'section' => 23
      ];

      $patient_id = $this->patientModel->insertPatient($data);

      if ($patient_id) {
        $date = date("Y-m-d");
        header("Location: details.php?patient_id=$patient_id&date=$date");
        exit();
      } else {
        echo "<div class='alert alert-danger'>Error inserting data!</div>";
      }
    }
  }
}

$controller = new PatientController();
$controller->handleRequest();
