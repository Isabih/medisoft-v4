<?php
require_once __DIR__ . '/../../models/zakhealth/VitalSignOnlineSyncModel.php';

class VitalSignOnlineSyncController
{
  private VitalSignOnlineSyncModel $model;
  private PDO $onlineDb;
  private PDO $localDb;

  public function __construct(PDO $onlineDb, PDO $localDb)
  {
    $this->onlineDb = $onlineDb;
    $this->localDb  = $localDb;
    $this->model    = new VitalSignOnlineSyncModel($onlineDb, $localDb);
  }

  /** 🔹 MAIN SYNC */
  public function sync(string $fosaid): array
  {
    try {
      $records = $this->model->getPendingOnlineRecords($fosaid);

      if (empty($records)) {
        return [
          'status'   => 'ok',
          'message'  => 'Nothing to sync',
          'fetched'  => 0,
          'inserted' => 0
        ];
      }

      $this->localDb->beginTransaction();
      $this->onlineDb->beginTransaction();

      $inserted = 0;

      foreach ($records as $row) {
        if ($this->model->insertLocalRecord($row)) {
          $this->model->markAsDownloaded((int)$row['id']);
          $inserted++;
        }
      }

      $this->localDb->commit();
      $this->onlineDb->commit();

      return [
        'status'   => 'success',
        'message'  => 'Sync completed',
        'fetched'  => count($records),
        'inserted' => $inserted
      ];
    } catch (Throwable $e) {
      if ($this->localDb->inTransaction()) {
        $this->localDb->rollBack();
      }
      if ($this->onlineDb->inTransaction()) {
        $this->onlineDb->rollBack();
      }
      throw $e;
    }
  }
}
