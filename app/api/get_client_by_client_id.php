<?php
require_once '../config/Database.php';
require_once '../models/Patient.php';
require_once '../models/InsurancePatient.php';
require_once '../models/Client.php';

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] === "GET") {
  if (!isset($_GET['client_id'])) {
    echo json_encode(["status" => "error", "message" => "Client ID is required"]);
    exit;
  }

  $client_id = intval($_GET['client_id']);

  $db = new Database();
  $conn = $db->conn;

  // Fetch client details
  $client_query = $conn->prepare("SELECT c.id AS client_id, c.service_id, c.district, c.sector, c.cellule, c.village, c.prisoner, c.disability, c.user_id,
               p.id AS patient_id, p.nida, p.beneficiary, p.age, p.sex, p.tel, p.section,
               i.id AS insurance_id, i.num_affiliation, i.insu_id
        FROM clientts c
        JOIN patients p ON c.patient_id = p.id
        JOIN insurance_patients i ON p.insurance_id = i.id
        WHERE c.client_id = ?
    ");
  $client_query->bind_param("i", $client_id);
  $client_query->execute();
  $result = $client_query->get_result();

  if ($result->num_rows > 0) {
    $client_data = $result->fetch_assoc();
    echo json_encode(["status" => "success", "data" => $client_data]);
  } else {
    echo json_encode(["status" => "error", "message" => "Client not found"]);
  }
}
