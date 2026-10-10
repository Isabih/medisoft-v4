<?php
// Database Connection Class
class Database
{
  private $host = "localhost";
  private $user = "root";
  private $pass = "raymond1";
  private $dbname = "gihogwenew";
  public $conn;

  public function __construct()
  {
    $this->conn = new mysqli($this->host, $this->user, $this->pass, $this->dbname);
    if ($this->conn->connect_error) {
      die("Connection failed: " . $this->conn->connect_error);
    }
  }
}

// Patient Model
class Patient
{
  private $conn;

  public function __construct($db)
  {
    $this->conn = $db;
  }

  public function insertPatient($data)
  {
    $stmt = $this->conn->prepare("INSERT INTO patients (nida, insurance_code, beneficiary, age, sex, tel, section, user_id, insurance_id, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
    $stmt->bind_param("sssisiisi", $data['nida'], $data['nida'], $data['beneficiary'], $data['age'], $data['sex'], $data['tel'], $data['section'], $data['user_id'], $data['insurance_patient_id']);
    return $stmt->execute() ? $this->conn->insert_id : false;
  }
}

// InsurancePatient Model
class InsurancePatient
{
  private $conn;

  public function __construct($db)
  {
    $this->conn = $db;
  }

  public function insertInsurancePatient($insu_client_id, $insurance_id)
  {
    $stmt = $this->conn->prepare("INSERT INTO insurance_patients (num_affiliation, insu_id, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
    $stmt->bind_param("si", $insu_client_id, $insurance_id);
    return $stmt->execute() ? $this->conn->insert_id : false;
  }
}

// Client Model
class Client
{
  private $conn;

  public function __construct($db)
  {
    $this->conn = $db;
  }

  public function insertClient($data)
  {
    $stmt = $this->conn->prepare("INSERT INTO clientts (patient_id, service_id, district, sector, cellule, village, time, prisoner, disability, user_id) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?)");
    $stmt->bind_param("iiiiiiiii", $data['patient_id'], $data['service_id'], $data['district'], $data['sector'], $data['cellule'], $data['village'], $data['prisoner'], $data['disability'], $data['user_id']);
    return $stmt->execute();
  }
}

// API Endpoint
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  header('Content-Type: application/json');
  $input = json_decode(file_get_contents("php://input"), true);
  $db = new Database();
  $insurancePatient = new InsurancePatient($db->conn);
  $patient = new Patient($db->conn);
  $client = new Client($db->conn);

  $db->conn->begin_transaction();
  try {
    $insurance_patient_id = $insurancePatient->insertInsurancePatient($input['insu_client_id'], $input['insurance_id']);
    if (!$insurance_patient_id) throw new Exception("Failed to insert insurance patient");

    $input['insurance_patient_id'] = $insurance_patient_id;
    $patient_id = $patient->insertPatient($input);
    if (!$patient_id) throw new Exception("Failed to insert patient");

    $input['patient_id'] = $patient_id;
    if (!$client->insertClient($input)) throw new Exception("Failed to insert client");

    $db->conn->commit();
    echo json_encode(["status" => "success", "message" => "Data inserted successfully"]);
  } catch (Exception $e) {
    $db->conn->rollback();
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
  }
}
