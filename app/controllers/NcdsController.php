<?php
require_once(__DIR__ . '/../models/NcdsModel.php');
require_once(__DIR__ . '/../config/Database.php');

class NcdsController
{
  private $model;
  private $conn;

  public function __construct()
  {
    $this->model = new NcdsModel();
    $db = new Database();
    $this->conn = $db->connect();
  }

  public function insertData($client_id, $data)
  {
    $vitael_map = [
      'BMI' => 1,
      'Height' => 2,
      'Poids' => 3,
      'Pressure' => 4,
      'Rate' => 5,
      'Mode' => 6,
      'Raison' => 7,
    ];

    foreach ($data as $key => $value) {
      if (!empty($value) && isset($vitael_map[$key])) {
        $vitael_id = $vitael_map[$key];

        if ($key === 'Mode') {
          $this->model->insert($client_id, $vitael_id, null, null, $value, null);
        } elseif ($key === 'Pressure') {
          $this->model->insert($client_id, $vitael_id, null, $value, null, null);
        } elseif ($key === 'Raison') {
          $this->model->insert($client_id, $vitael_id, null, null, null, $value);
        } else {
          $this->model->insert($client_id, $vitael_id, $value, null, null, null);
        }
      }
    }
  }

  public function upsertField($client_id, $field, $value)
  {
    $vitael_map = [
      'BMI' => 1,
      'Height' => 2,
      'Poids' => 3,
      'Pressure' => 4,
      'Rate' => 5,
      'Mode' => 6,
      'Raison' => 7,
    ];

    if (!isset($vitael_map[$field])) return;

    $vitael_id = $vitael_map[$field];

    try {
      $stmt = $this->conn->prepare("SELECT id FROM ncds WHERE client_id = ? AND vitael_id = ?");
      $stmt->execute([$client_id, $vitael_id]);
      $exists = $stmt->fetch();

      if ($field === 'Pressure') {
        $value_col = 'comment';
        $data = [':comment' => $value];
      } elseif ($field === 'Mode') {
        $value_col = 'mode_admission';
        $data = [':mode_admission' => $value];
      } elseif ($field === 'Raison') {
        $value_col = 'raison';
        $data = [':raison' => $value];
      } else {
        $value_col = 'value';
        $data = [':value' => $value];
      }

      if ($exists) {
        $sql = "UPDATE ncds SET $value_col = :$value_col WHERE client_id = :client_id AND vitael_id = :vitael_id";
      } else {
        $sql = "INSERT INTO ncds (client_id, date_admission, date_erollement, vitael_id, $value_col)
              VALUES (:client_id, CURDATE(), CURDATE(), :vitael_id, :$value_col)";
      }

      $data[':client_id'] = $client_id;
      $data[':vitael_id'] = $vitael_id;

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($data);
    } catch (PDOException $e) {
      error_log("DB Error: " . $e->getMessage());
    }
  }
}
