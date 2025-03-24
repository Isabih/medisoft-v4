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
        'district' => (int) $_POST["district"], //1
        'section' => (int) $_POST["section"], //2
        'sector' => (int) $_POST["sector"], //3
        'cellule' => (int) $_POST["cellule"], //4
        'village' => (int) $_POST["village"], //5
        'nida' => htmlspecialchars($_POST["nida"]), //6
        'famille' => htmlspecialchars($_POST["famille"])??'', //7.
        'insurance_code' => htmlspecialchars($_POST["insurance_code"])??'', // 8.
        'insurance_id' => (int) $_POST["insurance_id"]??0, //9.
        'department_aff' => htmlspecialchars($_POST["department_aff"])??'', //10.
        'beneficiary' => htmlspecialchars($_POST["beneficiary"]), //11.
        'chef' =>htmlspecialchars($_POST["chef"])??'', // 12.
        'age' =>htmlspecialchars($_POST["y"]."-".$_POST["m"]."-".$_POST["d"]), // 13.
        'sex' => (int) $_POST["sex"], // 14.
        'tel' => htmlspecialchars($_POST["tel"]), //15.
        'num_affiliation' => htmlspecialchars($_POST["num_affiliation"])??'', //16.
        'serie' => htmlspecialchars($_POST["serie"])??'', //17.
        'adherent' => htmlspecialchars($_POST["adherent"])??'', //18.
        'disability' => (int) $_POST["disability"]??'',//19.
        'prisoner' => (int) $_POST["prisoner"]??'', //20.
        'user_id' => (int) $_POST["user_id"], //22.
        'doctype' => htmlspecialchars($_POST["doctype"]), //18.
        'upid' => htmlspecialchars($_POST["upid"]), //23.
      ];

      $patient_id = $this->patientModel->insertPatient($data);

      if ($patient_id) {
        $date = date("Y-m-d");
        header("Location: ../../details.php?code1=$patient_id&date=$date");
        exit();
      } else {
        echo "<div class='alert alert-danger'>Error inserting data!</div>";
      }
    }
  }
}

$controller = new PatientController();
$controller->handleRequest();
