<?php
//app/models/fiches/LaboratoryModel.php

require_once __DIR__ . '/../../../link2.php';

class LaboratoryModel
{

  private $db;

  public function __construct()
  {
    $this->db = (new Database())->connect();
  }

  public function getLabOrders($client_id, $date)
  {
    $sql = "
            SELECT o.item, o.quantity, o.unityp, o.insured, a.act, a.act_id
            FROM orders o
            INNER JOIN acts a ON o.item = a.act_id
            WHERE o.client_id = ?
              AND o.type = 'laboratoire'
              AND o.date = ?
              AND o.deleted = 0
        ";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$client_id, $date]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function getLabResults($client_id, $date, $item)
  {
    $sql = "SELECT pos_neg_result, comment
                FROM lab_results
                WHERE client_id = ?
                  AND date = ?
                  AND exam_id = ?";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$client_id, $date, $item]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
}
