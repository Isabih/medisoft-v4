<?php
//app/models/fiches/HospitalisationModel.php

require_once __DIR__ . '/../../../link2.php';

class HospitalisationModel
{

  private $db;

  public function __construct()
  {
    $this->db = (new Database())->connect();
  }

  public function getHospOrders($client_id, $date)
  {
    $sql = "
            SELECT o.unityp, o.quantity, o.insured, a.act
            FROM orders o
            JOIN acts a ON o.item = a.act_id
            JOIN hospitals h ON h.order_id = o.order_id
            WHERE o.client_id = ?
              AND o.type = 'hospitalisation'
              AND o.date = ?
              AND o.deleted = 0
        ";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$client_id, $date]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function getDates($client_id, $date)
  {
    $sql = "
            SELECT entry_date, exit_date
            FROM hospitals h
            JOIN orders o ON h.order_id = o.order_id
            WHERE h.client_id = ?
              AND h.date = ?
              AND o.deleted = 0
        ";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$client_id, $date]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
}
