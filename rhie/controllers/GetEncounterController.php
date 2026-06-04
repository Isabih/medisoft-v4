<?php

require_once __DIR__ . '/../models/GetEncounterModel.php';

class EncounterController
{
    private PDO $db;

    private EncounterModel $model;

    /*
    |--------------------------------------------------------------------------
    | CONSTRUCTOR
    |--------------------------------------------------------------------------
    */
    public function __construct(PDO $db)
    {
        $this->db = $db;

        $this->model = new EncounterModel($this->db);
    }

    /*
    |--------------------------------------------------------------------------
    | VISIT
    |--------------------------------------------------------------------------
    */
    public function fetchVisitEncounterDetails($date, $client_id)
    {
        return $this->model->getVisitEncounterData(
            $date,
            $client_id
        );
    }

    /*
    |--------------------------------------------------------------------------
    | CONSULTATION
    |--------------------------------------------------------------------------
    */
    public function fetchConsultationEncounterDetails($date, $client_id)
    {
        return $this->model->getConsultationEncounterData(
            $date,
            $client_id
        );
    }

    /*
    |--------------------------------------------------------------------------
    | COMPLAINT
    |--------------------------------------------------------------------------
    */
    public function fetchComplaintEncounterDetails($date, $client_id)
    {
        return $this->model->getComplaintEncounterData(
            $date,
            $client_id
        );
    }

    /*
    |--------------------------------------------------------------------------
    | GENERAL ENCOUNTER
    |--------------------------------------------------------------------------
    */
    public function fetchEncounterDetails($date, $client_id)
    {
        return $this->model->getEncounterData(
            $date,
            $client_id
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DIAGNOSTIC
    |--------------------------------------------------------------------------
    */
    public function fetchDiagEncounterDetails($date, $client_id)
    {
        return $this->model->getDiagEncounterData(
            $date,
            $client_id
        );
    }

    /*
    |--------------------------------------------------------------------------
    | VITAL
    |--------------------------------------------------------------------------
    */
    public function fetchVitalEncounterDetails($date, $client_id)
    {
        return $this->model->getVitalEncounterData(
            $date,
            $client_id
        );
    }

    /*
    |--------------------------------------------------------------------------
    | LABO
    |--------------------------------------------------------------------------
    */
    public function fetchLaboEncounterDetails($date, $client_id)
    {
        return $this->model->getLaboEncounterData(
            $date,
            $client_id
        );
    }

    /*
    |--------------------------------------------------------------------------
    | LAB REQUEST
    |--------------------------------------------------------------------------
    */
    public function fetchLabRequestEncounterDetails($date, $client_id)
    {
        return $this->model->getLabRequestEncounterData(
            $date,
            $client_id
        );
    }

    /*
    |--------------------------------------------------------------------------
    | MEDICATION
    |--------------------------------------------------------------------------
    */
    public function fetchMedicationEncounterDetails($date, $client_id)
    {
        return $this->model->getMedicationEncounterData(
            $date,
            $client_id
        );
    }

    /*
    |--------------------------------------------------------------------------
    | MEDICATION ADMIN
    |--------------------------------------------------------------------------
    */
    public function fetchMedicationAdminEncounterDetails($date, $client_id)
    {
        return $this->model->getMedicationAdminEncounterData(
            $date,
            $client_id
        );
    }

    /*
    |--------------------------------------------------------------------------
    | NCD VITAL
    |--------------------------------------------------------------------------
    */
    public function fetchNCDsVitalEncounterData($date, $client_id)
    {
        return $this->model->getNCDsVitalEncounterData(
            $date,
            $client_id
        );
    }

    /*
    |--------------------------------------------------------------------------
    | NCD PLAINT
    |--------------------------------------------------------------------------
    */
    public function fetchNCDsPlaintEncounterData($date, $client_id)
    {
        return $this->model->getNCDsPlaintEncounterData(
            $date,
            $client_id
        );
    }

    /*
    |--------------------------------------------------------------------------
    | NCD DIAGNOSTIC
    |--------------------------------------------------------------------------
    */
    public function fetchNCDsDiagEncounterData($date, $client_id)
    {
        return $this->model->getNCDsDiagEncounterData(
            $date,
            $client_id
        );
    }

    /*
    |--------------------------------------------------------------------------
    | REFERRAL
    |--------------------------------------------------------------------------
    */
    public function fetchReferralEncounterDetails($date, $client_id)
    {
        return $this->model->getReferralEncounterData(
            $date,
            $client_id
        );
    }
}
