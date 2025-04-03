<?php
require_once __DIR__ . '/../models/Consult.php';

class ConsultController
{
  private $consultModel;

  public function __construct()
  {
    $this->consultModel = new Consult();
  }
}