<?php
require_once __DIR__ . '/../models/GetEncounterModel.php';

class EncounterController
{
  private $model;

  public function __construct()
  {
    $this->model = new EncounterModel();
  }

  public function fetchVisitEncounterDetails($date, $client_id)
  {
    $data = $this->model->getVisitEncounterData($date, $client_id);
    return $data;
  }

  public function fetchConsultationEncounterDetails($date, $client_id)
  {
    $data = $this->model->getConsultationEncounterData($date, $client_id);
    return $data;
  }

  public function fetchComplaintEncounterDetails($date, $client_id)
  {
    $data = $this->model->getComplaintEncounterData($date, $client_id);
    return $data;
  }

  public function fetchEncounterDetails($date, $client_id)
  {
    $data = $this->model->getEncounterData($date, $client_id);
    return $data;
  }

  public function fetchDiagEncounterDetails($date, $client_id)
  {
    $data = $this->model->getDiagEncounterData($date, $client_id);
    return $data;
  }

  public function fetchVitalEncounterDetails($date, $client_id)
  {
    $data = $this->model->getVitalEncounterData($date, $client_id);
    return $data;
  }

  public function fetchLaboEncounterDetails($date, $client_id)
  {
    $data = $this->model->getLaboEncounterData($date, $client_id);
    return $data;
  }

  public function fetchLabRequestEncounterDetails($date, $client_id)
  {
    $data = $this->model->getLabRequestEncounterData($date, $client_id);
    return $data;
  }

  public function fetchMedicationEncounterDetails($date, $client_id)
  {
    $data = $this->model->getMedicationEncounterData($date, $client_id);
    return $data;
  }

    public function fetchMedicationAdminEncounterDetails($date, $client_id)
  {
    $data = $this->model->getMedicationAdminEncounterData($date, $client_id);
    return $data;
  }

  public function fetchNCDsVitalEncounterData($date, $client_id)
  {
    $data = $this->model->getNCDsVitalEncounterData($date, $client_id);
    return $data;
  }

  public function fetchNCDsPlaintEncounterData($date, $client_id)
  {
    $data = $this->model->getNCDsPlaintEncounterData($date, $client_id);
    return $data;
  }

  public function fetchNCDsDiagEncounterData($date, $client_id)
  {
    $data = $this->model->getNCDsDiagEncounterData($date, $client_id);
    return $data;
  }

  public function fetchReferralEncounterDetails($date, $client_id)
  {
    $data = $this->model->getReferralEncounterData($date, $client_id);
    return $data;
  }
}
