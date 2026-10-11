<?php
// app/controllers/lab_results/RapidTestController.php
error_reporting(E_ALL);
ini_set('display_errors', 1);


require_once(__DIR__ . '/../../models/lab_results/RapidTestModel.php');

class RapidTestController
{
  private $model;

  public function __construct()
  {
    $this->model = new RapidTestModel();
  }

  public function saveRapidTest($data)
  {
    try {
      $db = $this->model->getDb();
      $db->beginTransaction();

      // 1. Check if order exists
      $existingOrder = $this->model->orderExists($data['client_id'], $data['item'], $data['date']);
      
      if ($existingOrder) {
        // If deleted, restore it; otherwise update
        if ($existingOrder['deleted'] == 1) {
          $this->model->restoreOrder($data);
        } else {
          $this->model->updateOrder($data);
        }
        $orderId = $existingOrder['order_id'];
      } else {
        $orderId = $this->model->insertOrder($data);
      }

      // 2. Check if exam_id already exists in lab_results, update or insert
      $existingLabResult = $this->model->examExists($data['client_id'], $data['item'], $data['date']);
      
      if ($existingLabResult) {
        $this->model->updateLabResult($data);
      } else {
        $this->model->insertLabResult($data);
      }

      $db->commit();

      return [
        'status' => 'success',
        'order_id' => $orderId,
        'action' => ($existingOrder && $existingLabResult) ? 'updated' : 'created'
      ];
    } catch (Exception $e) {
      if (isset($db)) {
        $db->rollBack();
      }
      return [
        'status' => 'error',
        'message' => $e->getMessage()
      ];
    }
  }

  public function deleteRapidTest($client_id, $exam_id, $date)
  {
    try {
      $result = $this->model->deleteLabResult($client_id, $exam_id, $date);
      return [
        'status' => 'success',
        'message' => 'Lab result deleted successfully'
      ];
    } catch (Exception $e) {
      return [
        'status' => 'error',
        'message' => $e->getMessage()
      ];
    }
  }
}
