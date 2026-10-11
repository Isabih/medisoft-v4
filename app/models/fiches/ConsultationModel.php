<?php
// app/models/fiches/ConsultationModel.php

require_once __DIR__ . '/../../../link2.php';

class ConsultationModel
{

  private $db;

  public function __construct()
  {
    $this->db = (new Database())->connect();
  }

  public function getConsultations($client_id, $date)
  {
    $sql = "
            SELECT o.user, o.quantity, o.unityp, a.act
            FROM orders o
            INNER JOIN acts a ON o.item = a.act_id
            WHERE o.client_id = ?
              AND o.type = 'consultation'
              AND o.date = ?
              AND o.deleted = 0
        ";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$client_id, $date]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
}
