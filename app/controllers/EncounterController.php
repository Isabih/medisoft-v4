<?php
require_once '../models/EncounterModel.php';

class EncounterController
{
  private $model;

  public function __construct()
  {
    $this->model = new EncounterModel();
  }

  public function generateEncounters($startDate = '2025-01-01')
  {
    $orders = $this->model->getPendingMedicineOrders($startDate);

    if (empty($orders)) {
      return ['status' => 'info', 'message' => 'No new orders found.'];
    }

    $grouped = [];

    // Group orders by client_id + date
    foreach ($orders as $order) {
      $key = $order['client_id'] . '_' . $order['date'];
      $grouped[$key][] = $order;
    }

    foreach ($grouped as $key => $group) {
      $first = $group[0];
      $client_id = $first['client_id'];
      $date = $first['date'];
      $time = $first['time'];
      $upid = $first['upid'];

      // Create main encounter if not exists
      if (!$this->model->checkMainEncounterExists($client_id, $date)) {
        $mainId = $this->generateUuid();
        $mainInserted = $this->model->insertEncounter([
          $mainId,
          'encountermedicine',
          $upid,
          null,
          $date,
          $time,
          1,
          date('Y-m-d H:i:s')
        ]);

        if ($mainInserted) {
          $this->model->logEncounterProcess(null, "Main encounter created for client $client_id on $date", 'success');
        } else {
          $this->model->logEncounterProcess(null, "Failed to create main encounter for client $client_id on $date", 'failure');
        }
      }

      // Create medicine encounters for each order
      foreach ($group as $order) {
        $encounterId = $this->generateUuid();
        $inserted = $this->model->insertEncounter([
          $encounterId,
          'medicine',
          $order['upid'],
          $order['order_id'],
          $order['date'],
          $order['time'],
          1,
          date('Y-m-d H:i:s')
        ]);

        if ($inserted) {
          $this->model->markOrderAsProcessed($order['order_id']);
          $this->model->logEncounterProcess($order['order_id'], 'Medicine encounter inserted', 'success');
        } else {
          $this->model->logEncounterProcess($order['order_id'], 'Failed to insert medicine encounter', 'failure');
        }
      }
    }

    return ['status' => 'success', 'message' => 'Encounters processed successfully.'];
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
}
