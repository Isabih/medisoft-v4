<?php
// app/controllers/forms/NurseFormController.php
require_once __DIR__ . '/../../models/forms/NurseFormModel.php';

class NurseFormController
{
  private $model;

  public function __construct()
  {
    $this->model = new NurseFormModel();
  }

  public function getNurseFormData($client_id, $date, $service)
  {
    if (!$client_id || !$date || !$service) {
      return [
        "status" => "error",
        "message" => "Missing parameters"
      ];
    }

    $orderInfo = $this->model->getOrderInfo($client_id, $date);

    if (!$orderInfo) {
      return [
        "status" => "error",
        "message" => "Order not found"
      ];
    }

    // Update printed
    $this->model->markAsPrinted($client_id, $date);

    // Get patient info
    $patientInfo = $this->model->getPatientInfo($client_id);

    // Get address
    $address = $this->model->getAddress();

    // MUSA Percentage mode (patient pays address.musa_patient_percentage of the insured lines)
    $musaBilling = $this->model->getMusaBilling($client_id, $patientInfo['insurance'] ?? '');

    // Get receiver name
    $receiverName = $this->model->getReceiverName($client_id, $date);

    // Check if order has hospitalisation
    $hasHospitalisation = $this->model->hasHospitalisation($client_id, $date);

    // Check if order has new or old case
    $hasNewOldCase = $this->model->hasNewOldCase($client_id, $date);

    // Get insured order count
    $insuredOrderCount = $this->model->getInsuredOrderCount($client_id, $date);

    // Get diagnoses
    $primaryDiagnoses = $this->model->getPrimaryDiagnoses($client_id, $date, $service);

    // Get secondary diagnoses
    $secondaryDiagnoses = $this->model->getSecondaryDiagnoses($client_id, $date);

    // Get billing details
    $billingDetails = $this->model->getBillingDetails($client_id, $date, $service);

    $patientReferences = $this->model->getPatientReference($client_id, $date);

    if (!empty($patientReferences)) {
        foreach ($patientReferences as $ref) {
            $billingDetails['other'][] = [
                "description" => "Transfer to: " . $ref['hospital_name'] .
                                 " (Reason: " . $ref['reason_name'] . ")",
                "quantity" => 1,
                "unit_cost" => 0,
                "total" => 0,
                "insured" => 0,
                "lab_result" => null,
                "posologie" => null,
                "entry_date" => null,
                "exit_date" => null
            ];
        }
    }

    // Get beneficiary signature
    $beneficiarySignature = $this->model->getBeneficiarySignature($client_id, $date);

    // Get treated nurses
    $treatedNurses = $this->model->getTreatedNurses($client_id, $date, $service);

    $treatedNurseData = [
      "nurseNames"      => $treatedNurses["nurseNames"],
      "signed"          => $treatedNurses["signed"],
      "signature_image" => $treatedNurses["signature_image"]
    ];


    return [
      "status" => "success",
      "order" => $orderInfo,
      "patient" => $patientInfo,
      "address" => $address,
      "musaBilling" => $musaBilling,
      "receiverName" => $receiverName,
      "hasHospitalisation" => $hasHospitalisation,
      "hasNewOldCase" => $hasNewOldCase,
      "insuredOrderCount" => $insuredOrderCount,
      "primaryDiagnoses" => $primaryDiagnoses,
      "secondaryDiagnoses" => $secondaryDiagnoses,
      "billingDetails" => $billingDetails,
      "beneficiarySignature" => $beneficiarySignature,
      "treatedNurses" => $treatedNurses,
      "patientReferences" => $patientReferences
    ];
  }
}
