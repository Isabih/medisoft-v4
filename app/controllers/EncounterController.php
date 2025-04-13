<?php
require_once '../models/EncounterModel.php';

class EncounterController
{
  private $db;
  private $model;

  public function __construct()
  {
    $database = new Database();
    $this->db = $database->connect();
    $this->model = new EncounterModel($this->db);
  }

  // Generate encounters for medicines
  public function generateMedicineEncounters($startDate = '2025-01-01')
  {
    $this->generateEncounters($startDate, 'medicine');
  }

  // Generate encounters for lab results
  public function generateLabEncounters($startDate = '2025-01-01')
  {
    $this->generateEncounters($startDate, 'lab');
  }

  // Common function to generate encounters
  private function generateEncounters($startDate, $type)
  {
    $table = ($type == 'medicine') ? 'orders' : 'lab_results';
    $idColumn = ($type == 'medicine') ? 'order_id' : 'test_id';
    $typeColumn = ($type == 'medicine') ? 'med' : 'lab';

    // Query the correct table (orders or lab_results)
    $sql = "SELECT $idColumn, l.date, NOW(), 2, NOW(), l.exam_id, l.client_id, u.upid
                FROM $table l
                JOIN upid_patients u ON l.client_id = u.client_id
                WHERE l.rhie_status = 0 AND l.date BETWEEN ? AND CURRENT_DATE()
                ORDER BY l.time";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([$startDate]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $grouped = [];
    foreach ($results as $result) {
      $key = $result['client_id'] . '_' . $result['date'];
      $grouped[$key][] = $result;
    }

    $successCount = 0;

    foreach ($grouped as $key => $group) {
      $first = $group[0];
      $upid = $first['upid'];
      $date = $first['date'];
      $time = $first['time'];

      // Check if main encounter already exists
      $mainType = ($type == 'medicine') ? 'encountermedicine' : 'encounterlabo';
      if (!$this->model->checkMainEncounterExists($upid, $date, $mainType)) {
        $mainId = $this->generateUuid();
        $mainInserted = $this->model->insertMainEncounter([
          $mainId,
          $mainType,
          $upid,
          $date,
          $time,
          1,
          date('Y-m-d H:i:s')
        ]);

        if (!$mainInserted) {
          $this->model->logEncounterProcess(null, "Failed main encounter for upid $upid on $date", 'error');
          continue; // skip this group
        }
      }

      foreach ($group as $result) {
        $this->model->insertEncounter([
          $this->generateUuid(),
          ($type == 'medicine' ? 'medicine' : 'lab'),
          $upid,
          $result[$idColumn],
          $result['date'],
          $result['time'],
          1,
          date('Y-m-d H:i:s')
        ]);

        $this->model->markOrderAsUploaded($result[$idColumn], $type);
        $this->model->logEncounterProcess($result[$idColumn], "Inserted $type encounter", 'success');
      }

      $successCount++;
    }

    return [
      'status' => 'success',
      'message' => "$successCount $type encounters created."
    ];
  }

  // Generate UUID
  private function generateUuid()
  {
    return sprintf(
      '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
      mt_rand(0, 0xffff),
      mt_rand(0, 0xffff),
      mt_rand(0, 0xffff),
      mt_rand(0, 0x0fff) | 0x4000,
      mt_rand(0, 0x3fff) | 0x8000,
      mt_rand(0, 0xffff),
      mt_rand(0, 0xffff),
      mt_rand(0, 0xffff)
    );
  }
}
