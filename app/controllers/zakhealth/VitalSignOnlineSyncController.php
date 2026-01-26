<?php
require_once __DIR__ . '/../../models/zakhealth/VitalSignOnlineSyncModel.php';

class VitalSignOnlineSyncController
{
  private $model;

  public function __construct(PDO $onlineDb, PDO $localDb)
  {
    $this->model = new VitalSignOnlineSyncModel($onlineDb, $localDb);
  }

  public function sync()
  {
    $records = $this->model->getPendingOnlineRecords();
    $inserted = 0;

    foreach ($records as $row) {
      if ($this->model->insertLocalRecord($row)) {
        $this->model->markAsDownloaded($row['id']);
        $inserted++;
      }
    }

    return [
      'status'   => 'success',
      'fetched'  => count($records),
      'inserted' => $inserted
    ];
  }

  public function fetchByClientAndDate()
  {
    if (!isset($_GET['client_id'], $_GET['date'])) {
      return [
        'status'  => false,
        'message' => 'Missing client_id or date'
      ];
    }

    $client_id = (int) $_GET['client_id'];
    $date      = $_GET['date'];

    $data = $this->model->getByClientAndDate($client_id, $date);

    if (empty($data)) {
      return [
        'status'  => false,
        'message' => 'No vital signs found'
      ];
    }

    return [
      'status' => true,
      'count'  => count($data),
      'data'   => $data
    ];
  }

  public function confirmVitals()
  {
    $rows = $this->model->getByClientAndDate(
      (int)$_POST['patient_id'],
      $_POST['date']
    );

    if (empty($rows)) {
      return ['status' => false, 'message' => 'No data'];
    }

    $processedIds = [];

    foreach ($rows as $row) {
      $vitalId = $this->model->getVitalIdByName($row['vital_name']);

      if (!$vitalId) {
        continue; // skip unknown vital
      }

      $this->model->insertVitalSign([
        'patient_id'       => $row['patient_id'],
        'vital_id'         => $vitalId,
        'value'            => $row['vital_value'],
        'measurement_time' => $row['measurement_time']
      ]);

      $processedIds[] = $row['id'];
    }

    $this->model->updateTransferStatus($processedIds, 1);

    return ['status' => true, 'inserted' => count($processedIds)];
  }

  public function cancelVitals()
  {
    $rows = $this->model->getByClientAndDate(
      (int)$_POST['patient_id'],
      $_POST['date']
    );

    if (empty($rows)) {
      return ['status' => false];
    }

    $ids = array_column($rows, 'id');
    $this->model->updateTransferStatus($ids, 2);

    return ['status' => true];
  }
}
