<?php
// app/controllers/zakhealth/AncUploadController.php

require_once __DIR__ . '/../../models/zakhealth/AncUploadModel.php';

class AncUploadController
{
  private AncUploadModel $model;

  public function __construct()
  {
    $this->model = new AncUploadModel();
  }

  public function upload(): void
  {
    // Fetch pending records
    $service_id = 2; // ANC service ID
    // $service_id = $_GET['service_id'] ?? 2; // ANC service ID
    $records = $this->model->getPendingRecords($service_id);

    if (empty($records)) {
      echo "[INFO] No pending ANC records.\n";
      return;
    }

    echo "[INFO] Found " . count($records) . " pending records.\n";

    foreach ($records as $row) {
      $patientId = (int)$row['patient_id'];

      try {
        // 1️⃣ Insert into ONLINE DB
        $inserted = $this->model->insertOnline($row);

        if (!$inserted) {
          throw new Exception("Online insert failed");
        }

        // 2️⃣ Mark local record as uploaded
        $updated = $this->model->markAsUploaded($patientId);

        if (!$updated) {
          throw new Exception("Failed to mark record as uploaded");
        }

        echo "[SUCCESS] Uploaded patient_id: {$patientId}\n";
      } catch (Throwable $e) {
        echo "[ERROR] patient_id {$patientId}: {$e->getMessage()}\n";
      }
    }
  }
}
