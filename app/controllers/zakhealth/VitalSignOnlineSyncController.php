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
}
