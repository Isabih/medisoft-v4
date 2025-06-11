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

  public function upsertField($client_id, $field, $value)
  {
    // error_log("🔄 upsertField called with client_id: $client_id, field: $field, value: $value"); 

    $vitael_map = [
      'bmi' => 1,
      'height' => 2,
      'poids' => 3,
      'pressure' => 4,
      'rate' => 5,
      'mode_admission' => 6,
      'raison' => 7,
      'zone' => 8,
      'case' => 9,
      'comorbidity' => 10,
      'systolic' => 11,
      'diastolic' => 12,
      'bg' => 13,
      'hba1c' => 14,
      'classification' => 17,
      'diagnosis' => 19,
      'oxygene' => 20,
    ];

    if (!isset($vitael_map[$field])) return;

    $vitael_id = $vitael_map[$field];
    $date = $_POST['date'] ?? date('Y-m-d');

    try {
      // ✅ Check if record already exists for client, field, and date
      $stmt = $this->conn->prepare("SELECT id FROM ncds WHERE client_id = ? AND vitael_id = ? AND date = ?");
      $stmt->execute([$client_id, $vitael_id, $date]);
      $exists = $stmt->fetch();

      // Determine which column to update based on the field
      $extra_cols = '';
      $extra_placeholders = '';
      $extra_data = [];

      if (in_array($field, ['pressure', 'mode_admission', 'raison','comorbidity']) && !empty($value)) {
        $value_col = 'value, comment';
        $data = [
          ':value' => 0,
          ':comment' => $value
        ];

        // Add conditional date columns
        if ($field === 'raison') {
          $extra_cols = ', date_raison';
          $extra_placeholders = ', :date_raison';
          $extra_data[':date_raison'] = $date;
        } elseif ($field === 'mode_admission') {
          $extra_cols = ', date_admission';
          $extra_placeholders = ', :date_admission';
          $extra_data[':date_admission'] = $date;
        }

        $columns = 'value, comment' . $extra_cols;
        $placeholders = ':value, :comment' . $extra_placeholders;
        $data = array_merge($data, $extra_data);
      } else {
        $value_col = 'value';
        $columns = 'value';
        $placeholders = ':value';
        $data = [
          ':value' => $value
        ];
      }

      // ✅ Update or Insert
      if ($exists) {
        if ($columns === 'value, comment' . $extra_cols) {
          $set_clause = 'value = :value, comment = :comment';
          if ($field === 'raison') {
            $set_clause .= ', date_raison = :date_raison';
          } elseif ($field === 'mode_admission') {
            $set_clause .= ', date_admission = :date_admission';
          }
          $sql = "UPDATE ncds SET $set_clause WHERE client_id = :client_id AND vitael_id = :vitael_id AND date = :date";
        } else {
          $sql = "UPDATE ncds SET value = :value WHERE client_id = :client_id AND vitael_id = :vitael_id AND date = :date";
        }
      } else {
        $sql = "INSERT INTO ncds (client_id, date_erollement, date, vitael_id, $columns) 
            VALUES (:client_id, CURDATE(), :date, :vitael_id, $placeholders)";
      }


      // Add remaining parameters to $data
      $data[':client_id'] = $client_id;
      $data[':vitael_id'] = $vitael_id;
      $data[':date'] = $date;

      // Prepare and execute
      $stmt = $this->conn->prepare($sql);
      $stmt->execute($data);
    } catch (PDOException $e) {
      error_log("DB Error: " . $e->getMessage());
    }
  }
}
