<?php
// app/controllers/zakhealth/AncUploadController.php
require_once __DIR__ . '/../../models/zakhealth/AncUploadModel.php';

class AncUploadController
{
  private $model;

  public function __construct()
  {
    $this->model = new AncUploadModel();
  }

  public function upload()
  {
    $records = $this->model->getPendingRecords();

    if (!$records) {
      echo "No pending ANC records.\n";
      return;
    }

    foreach ($records as $row) {
      try {
        $this->model->insertOnline($row);
        $this->model->markAsUploaded($row['patient_id']);

        echo "Uploaded patient_id: {$row['patient_id']}\n";
      } catch (Exception $e) {
        echo "Error patient_id {$row['patient_id']}: "
          . $e->getMessage() . "\n";
      }
    }
  }
}
