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

  public function generateEncounters($startDate = '2025-01-01')
  {
    $sql = "SELECT o.order_id, o.date, o.time, o.type, o.item, o.client_id, u.upid
              FROM orders o
              JOIN upid_patients u ON o.client_id = u.client_id
              WHERE o.type = 'med' AND o.rhie_status = 0 AND o.date BETWEEN ? AND CURRENT_DATE()
              ORDER BY o.date, o.client_id, o.time";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([$startDate]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $grouped = [];
    foreach ($orders as $order) {
      $key = $order['client_id'] . '_' . $order['date'];
      $grouped[$key][] = $order;
    }

    $successCount = 0;

    foreach ($grouped as $key => $group) {
      $first = $group[0];
      $upid = $first['upid'];
      $date = $first['date'];
      $time = $first['time'];

      // ✅ Check if main encounter already exists
      if (!$this->model->checkMainEncounterExists($upid, $date)) {
        $mainId = $this->generateUuid(); // Use $this->generateUuid() to call the private method
        $mainInserted = $this->model->insertMainEncounter([
          $mainId,
          'encountermedicine',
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

      foreach ($group as $order) {
        $this->model->insertEncounter([
          $this->generateUuid(), // Use $this->generateUuid() to call the private method
          'medicine',
          $upid,
          $order['order_id'],
          $order['date'],
          $order['time'],
          1,
          date('Y-m-d H:i:s')
        ]);
        $this->model->markOrderAsUploaded($order['order_id']);
        $this->model->logEncounterProcess($order['order_id'], "Inserted medicine encounter", 'success');
      }

      $successCount++;
    }

    return [
      'status' => 'success',
      'message' => "$successCount main encounters created."
    ];
  }

  // Generate a UUID (Universally Unique Identifier)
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
