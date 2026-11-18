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

  public function searchActs($type, $insu, $query = '')
  {
    $acts = $this->consultModel->getActs($type, $insu, $query);
    echo json_encode($acts);
  }

  public function searchRapidExams($type, $insu, $query = '')
  {
    $acts = $this->consultModel->getRapidExams($type, $insu, $query);
    echo json_encode($acts);
  }

  public function searchActsNoInsured($insu, $query = '')
  {
    $acts = $this->consultModel->getActsNoInsured($insu, $query);
    echo json_encode($acts);
  }

  public function searchDiagnostics($query = '')
  {
    $diags = $this->consultModel->getDiagnostics($query);
    echo json_encode($diags);
  }
  public function searchDiagnostic_sec($query = '')
  {
    $diags = $this->consultModel->getDiagnostic_sec($query);
    echo json_encode($diags);
  }

  public function searchDrugs($query = '')
  {
    $drugs = $this->consultModel->getDrugs($query);
    echo json_encode($drugs);
  }

  public function searchConsummables($query, $insu)
  {
    $consum = $this->consultModel->getConsummables($query, $insu);
    echo json_encode($consum);
  }

  public function searchConsummablesNoMed($query = '')
  {
    $consum = $this->consultModel->getConsummablesNoMed($query);
    echo json_encode($consum);
  }
}