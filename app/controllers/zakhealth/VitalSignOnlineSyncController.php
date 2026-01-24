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
}
