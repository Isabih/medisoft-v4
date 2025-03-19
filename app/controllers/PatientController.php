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
        'insurance_id' => (int) $_POST["insurance_id"], //1.
        'date' => (int) $_POST["date"], //2.
        'chefid' => (int) $_POST["chefid"], // 3.
        'beneficiary' => htmlspecialchars($_POST["beneficiary"]), //4.
        'section' => (int) $_POST["section"], //5.
        'user_id' => (int) $_POST["user_id"], //6.
        'tel' => htmlspecialchars($_POST["tel"]), //7.
        'percentage' => (int) $_POST["percentage"], //8.
        'disability' => (int) $_POST["disability"],//9.
        'prisoner' => (int) $_POST["prisoner"], //10.
        'chef' => (int) $_POST["chef"], // 11.
        'nida' => htmlspecialchars($_POST["nida"]), //12.
        'famille' => htmlspecialchars($_POST["famille"]), //13.
        'upid' => (int) $_POST["upid"], //14.
        'age' => (int) $_POST["age"], //15.
        'sex' => (int) $_POST["sex"], //16.
        'district' => (int) $_POST["district"], //17
        'sector' => (int) $_POST["sector"], //18
        'cellule' => (int) $_POST["cellule"], //19
        'village' => (int) $_POST["village"], //20
        'service_id' => (int) $_POST["service_id"], //21.
        'insu_client_id' => htmlspecialchars($_POST["insu_client_id"]),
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
