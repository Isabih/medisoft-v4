<?php

require_once '../models/EncounterModel.php';
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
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

  public function generateEncounters($startDate = '2025-01-01')
  {
    $sql = "SELECT o.order_id, o.date, o.time, o.client_id, u.upid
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

    foreach ($grouped as $group) {
      $first = $group[0];
      $client_id = $first['client_id'];
      $upid = $first['upid'];
      $date = $first['date'];
      $time = $first['time'];

      if (!$this->model->checkMainEncounterExists($upid, $client_id, $date)) {
        $this->model->insertMainEncounter([
          $this->generateUuid(),
          'encountermedicine',
          $upid,
          $client_id,
          $date,
          $time,
          2,
          date('Y-m-d H:i:s')
        ]);
      }

      foreach ($group as $order) {
        $this->model->insertEncounter([
          $this->generateUuid(),
          'medicine',
          $upid,
          $client_id,
          $order['order_id'],
          'orders',
          $order['date'],
          $order['time'],
          2,
          date('Y-m-d H:i:s')
        ]);
        $this->model->markOrderAsUploaded($order['order_id']);
      }
    }

    echo "✔️ Inserted encounter for order/test ID {$orders['order_id']}" . PHP_EOL;

  }

  public function generateLabEncounters($startDate = '2025-01-01')
  {
    $sql = "SELECT l.test_id, l.date, l.time, l.exam_id, l.client_id, u.upid
            FROM lab_results l
            JOIN upid_patients u ON l.client_id = u.client_id
            WHERE l.rhie_status = 0 AND l.date BETWEEN ? AND CURRENT_DATE()
            ORDER BY l.date, l.client_id, l.time";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$startDate]);
    $labs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $grouped = [];
    foreach ($labs as $lab) {
      $key = $lab['client_id'] . '_' . $lab['date'];
      $grouped[$key][] = $lab;
    }

    foreach ($grouped as $group) {
      $first = $group[0];
      $client_id = $first['client_id'];
      $upid = $first['upid'];
      $date = $first['date'];
      $time = $first['time'];

      if (!$this->model->checkMainEncounterExists($upid, $client_id, $date)) {
        $this->model->insertMainEncounter([
          $this->generateUuid(),
          'encounterlabo',
          $upid,
          $client_id,
          $date,
          $time,
          2,
          date('Y-m-d H:i:s')
        ]);
      }

      foreach ($group as $lab) {
        $this->model->insertEncounter([
          $this->generateUuid(),
          'lab',
          $upid,
          $client_id,
          $lab['test_id'],
          'lab_results',
          $lab['date'],
          $lab['time'],
          2,
          date('Y-m-d H:i:s')
        ]);
        $this->model->markLabAsUploaded($lab['test_id']);
      }

      echo "✔️ Inserted encounter for order/test ID {$lab['test_id']}" . PHP_EOL;
    }
  }
}
