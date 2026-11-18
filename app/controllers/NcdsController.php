<?php
require_once(__DIR__ . '/../models/NcdsModel.php');
require_once(__DIR__ . '/../../link2.php');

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

  public function upsertField($client_id, $field, $value, $date = null)
  {
    $vitael_map = [
      'bmi' => 1,
      // 'height' => 2,
      // 'poids' => 3,
      // 'pressure' => 4,
      // 'rate' => 5,
      'mode_admission' => 6,
      'raison' => 7,
      'zone' => 8,
      'case' => 9,
      'comorbidity' => 10,
      // 'systolic' => 11,
      // 'diastolic' => 12,
      'bg' => 13,
      'hba1c' => 14,
      'classification' => 17,
      'diagnosis' => 19,
      // 'oxygene' => 20,
      // 'temperature' => 29,
      'mois' => 21,
      'glucemie' => 27,
    ];

    if (!isset($vitael_map[$field])) return;

    $vitael_id = $vitael_map[$field];
    // $date = $_POST['date'] ?? date('Y-m-d');

    try {
      // Check if record exists
      $stmt = $this->conn->prepare("SELECT id FROM ncds WHERE client_id = ? AND vitael_id = ? AND date = ?");
      $stmt->execute([$client_id, $vitael_id, $date]);
      $exists = $stmt->fetch();

      // Prepare default values
      $columns = 'value';
      $placeholders = ':value';
      $data = [':value' => $value];

      // Handle special cases
      if ($field === 'mois') {
        $columns = 'value, mois';
        $placeholders = ':value, :mois';
        $data = [':value' => 0, ':mois' => $value];
      } elseif ($field === 'raison') {
        $columns = 'value, comment, date_raison';
        $placeholders = ':value, :comment, :date_raison';
        $data = [':value' => 0, ':comment' => $value, ':date_raison' => $date];
      } elseif ($field === 'mode_admission') {
        $columns = 'value, comment, date_admission';
        $placeholders = ':value, :comment, :date_admission';
        $data = [':value' => 0, ':comment' => $value, ':date_admission' => $date];
      } elseif (in_array($field, ['pressure', 'comorbidity'])) {
        $columns = 'value, comment';
        $placeholders = ':value, :comment';
        $data = [':value' => 0, ':comment' => $value];
      }

      // Build SQL query
      if ($exists) {
        // UPDATE
        if ($field === 'mois') {
          $sql = "UPDATE ncds SET value = :value, mois = :mois WHERE client_id = :client_id AND date = :date";
        } elseif ($field === 'raison') {
          $sql = "UPDATE ncds SET value = :value, comment = :comment, date_raison = :date_raison WHERE client_id = :client_id AND vitael_id = :vitael_id AND date = :date";
        } elseif ($field === 'mode_admission') {
          $sql = "UPDATE ncds SET value = :value, comment = :comment, date_admission = :date_admission WHERE client_id = :client_id AND vitael_id = :vitael_id AND date = :date";
        } elseif (in_array($field, ['pressure', 'comorbidity'])) {
          $sql = "UPDATE ncds SET value = :value, comment = :comment WHERE client_id = :client_id AND vitael_id = :vitael_id AND date = :date";
        } else {
          $sql = "UPDATE ncds SET value = :value WHERE client_id = :client_id AND vitael_id = :vitael_id AND date = :date";
        }
      } else {
        // INSERT
        $sql = "INSERT INTO ncds (client_id, date_erollement, date, vitael_id, $columns) VALUES (:client_id, CURDATE(), :date, :vitael_id, $placeholders)";
      }

      // Common params
      $data[':client_id'] = $client_id;
      $data[':vitael_id'] = $vitael_id;
      $data[':date'] = $date;

      // Execute INSERT or UPDATE
      $stmt = $this->conn->prepare($sql);
      $stmt->execute($data);

      // Additional UPDATE if it's "mois"
      // Additional logic if field is "mois"
      if ($field === 'mois') {
        // Update mois field
        $stmtUpdate = $this->conn->prepare("UPDATE ncds SET mois = :mois WHERE client_id = :client_id AND date = :date");
        $stmtUpdate->execute([
          ':mois' => $value,
          ':client_id' => $client_id,
          ':date' => $date
        ]);

        // Check if classification (vitael_id = 17) exists for this client on the same date
        $stmtCheck17 = $this->conn->prepare("SELECT id FROM ncds 
        WHERE client_id = :client_id AND vitael_id = 17 AND date = :date
        ");
        $stmtCheck17->execute([
          ':client_id' => $client_id,
          ':date' => $date
        ]);

        $classificationExists = $stmtCheck17->fetch();

        if (!$classificationExists) {
          // Try to get the latest previous classification value for the same client
          $stmtLastValue = $this->conn->prepare("SELECT value FROM ncds 
          WHERE client_id = :client_id AND vitael_id = 17 
          ORDER BY date DESC, id DESC 
          LIMIT 1
          ");
          $stmtLastValue->execute([
            ':client_id' => $client_id
          ]);

          $last = $stmtLastValue->fetch();
          $lastValue = $last ? $last['value'] : 1; // if not found, use 1 as default

          // Insert classification with either last value or 1
          $stmtInsert17 = $this->conn->prepare("INSERT INTO ncds (client_id, date_erollement, date, vitael_id, value, mois) 
          VALUES (:client_id, CURDATE(), :date, 17, :value, :mois)
          ");

          $stmtInsert17->execute([
            ':client_id' => $client_id,
            ':date' => $date,
            ':value' => $lastValue,
            ':mois' => $value
          ]);
        }
      }
    } catch (PDOException $e) {
      error_log("DB Error in upsertField: " . $e->getMessage());
    }
  }
}