<?php
require_once __DIR__ . '/../models/Patient.php';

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
        'district' => (int) $_POST["district"],
        'section' => (int) $_POST["section"],
        'sector' => (int) $_POST["sector"],
        'cellule' => (int) $_POST["cellule"],
        'village' => (int) $_POST["village"],
        'nida' => htmlspecialchars($_POST["nida"]),
        'famille' => htmlspecialchars($_POST["famille"]) ?? '',
        'insurance_code' => htmlspecialchars($_POST["insurance_code"]) ?? '',
        'insurance_id' => (int) $_POST["insurance_id"] ?? 0,
        'department_aff' => htmlspecialchars($_POST["department_aff"]) ?? '',
        'beneficiary' => htmlspecialchars($_POST["beneficiary"]),
        'chef' => htmlspecialchars($_POST["chef"]) ?? '',
        'age' => htmlspecialchars($_POST["y"] . "-" . $_POST["m"] . "-" . $_POST["d"]),
        'sex' => (int) $_POST["sex"],
        'tel' => htmlspecialchars($_POST["tel"]),
        'num_affiliation' => htmlspecialchars($_POST["num_affiliation"]) ?? '',
        'serie' => htmlspecialchars($_POST["serie"]) ?? '',
        'adherent' => htmlspecialchars($_POST["adherent"]) ?? '',
        'disability' => (int) $_POST["disability"] ?? '',
        'prisoner' => (int) $_POST["prisoner"] ?? '',
        'user_id' => (int) $_POST["user_id"],
        'doctype' => htmlspecialchars($_POST["documentType"]),
        'upid' => htmlspecialchars($_POST["upid"]),
        'service_id' => (int) $_POST["service_id"], // Capture the service ID
        'date' => $_POST["date"] // Capture the date
      ];

      // Insert patient data
      $patient_id = $this->patientModel->insertPatient($data);

      // If patient is inserted successfully, insert the service
      if ($patient_id) {
          // Insert service data into clientts table
          $this->patientModel->insertService($patient_id, $data['service_id'], $data['date']);
          
          // Redirect to the details page
          $date = date("Y-m-d");
          header("Location: ../../detail/details.php?client_id=$patient_id&date=$date&service=" . $data['service_id']);
          exit();
      } else {
          echo "<div class='alert alert-danger'>Error inserting data!</div>";
      }
    }
  }
}

$controller = new PatientController();
$controller->handleRequest();