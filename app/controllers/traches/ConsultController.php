<?php
require_once __DIR__ . '/../models/Consult.php';

class ConsultController
{
  private $consultModel;

  public function __construct()
  {
    $this->consultModel = new Consult();
  }

  public function getActs($type, $insu)
  {
    $acts = $this->consultModel->getActs($type, $insu);
    echo json_encode($acts);
  }

  public function insertAct($act_id, $act, $code, $price)
  {
    $result = $this->consultModel->insertAct($act_id, $act, $code, $price);
    echo json_encode(['success' => $result]);
  }

}
