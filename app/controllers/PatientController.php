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
      $insurance_fields = [
        'rssb_percentages',
        'insu_client_id',
        'mmi_percentages',
        'prime_percentages',
        'ubf_percentages',
        'eden_percentages',
        'ur_percentages',
        'san_percentages',
        'rad_percentages',
        'gbv_percentages',
        'prive_percentages',
      ];

      $insurance_id = 0;

      foreach ($insurance_fields as $insu) {
        if (!empty($_POST[$insu])) {
          $insurance_id = (int) $_POST[$insu];
          break;
        }
      }

      $insurance_code = '';
      $insurance_code_fields = [
        'insurance_code_musa',
        'insurance_code_prime',
        'insurance_code_ubf',
        'insurance_code_eden',
        'insurance_code_ur',
        'insurance_code_gbv',
        'num_affiliation_rssb',
        'num_affiliation_mmi',
        'num_affiliation_sanlam',
        'num_affiliation_radiant',
      ];


      foreach ($insurance_code_fields as $field) {
        if (!empty($_POST[$field])) {
          $insurance_code = htmlspecialchars($_POST[$field]);
          break;
        }
      }
      $serie_fields = ['serie_rssb', 'serie_mmi'];

      $serie_value = '';
      foreach ($serie_fields as $field) {
        if (!empty($_POST[$field])) {
          $serie_value = htmlspecialchars($_POST[$field]);
          break;
        }
      }
      $adherent_fields = ['rssb_adherent', 'mmi_adherent'];
      $adherent_value = '';
      foreach ($adherent_fields as $field) {
        if (!empty($_POST[$field])) {
          $adherent_value = htmlspecialchars($_POST[$field]);
          break;
        }
      }

      $zone = htmlspecialchars($_POST["zone"] ?? '');

      $famille = $insurance_id === 6
        ? htmlspecialchars($_POST["departement_rssb"] ?? '')
        : htmlspecialchars($_POST["famille"] ?? '');

      $data = [
        'district' => (int) $_POST["district"],
        'section' => (int) $_POST["section"],
        'sector' => (int) $_POST["sector"],
        'cellule' => (int) $_POST["cellule"],
        'village' => (int) $_POST["village"],
        'nida' => htmlspecialchars($_POST["nida"]),
        'famille' => $famille,
        'insurance_code' => $insurance_code,
        'insurance_id' => $insurance_id,
        'department_aff' => $zone,
        'beneficiary' => htmlspecialchars($_POST["beneficiary"]),
        'chef' => htmlspecialchars($_POST["chef"] ?? ''),
        'age' => htmlspecialchars($_POST["y"] . "-" . $_POST["m"] . "-" . $_POST["d"]),
        'sex' => (int) $_POST["sex"],
        'tel' => htmlspecialchars($_POST["tel"]),
        'num_affiliation' => htmlspecialchars($_POST["num_affiliation"] ?? ''),
        // 'serie' => htmlspecialchars($_POST["serie"] ?? ''),
        'serie' => $serie_value,
        // 'adherent' => htmlspecialchars($_POST["adherent"] ?? ''),
        'adherent' => $adherent_value,
        'disability' => (int) ($_POST["disability"] ?? 0),
        'prisoner' => (int) ($_POST["prisoner"] ?? 0),
        'user_id' => isset($_SESSION["user_id"]) ? (int) $_SESSION["user_id"] : (int) $_POST["user_id"],
        'doctype' => htmlspecialchars($_POST["documentType"] ?? ''),
        'upid' => htmlspecialchars($_POST["upid"]),
        'service_id' => (int) $_POST["service_id"],
        'date' => $_POST["date"]
      ];

      // Insert patient data
      $patient_id = $this->patientModel->insertPatient($data);
      // echo '<pre>';
      // print_r($data);
      // echo '</pre>';
      // exit;

      if ($patient_id) {
        $this->patientModel->insertService($patient_id, $data['service_id'], $data['date']);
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