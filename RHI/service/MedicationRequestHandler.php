<?php

require_once '../pojo/MedicationRequest.php';
require_once '../config/config.php';

class MedicationRequestHandler
{
    /**
     * Creates a MedicationRequest object and sets data from an array.
     *
     * @param array $data
     * @return MedicationRequest
     */
    public static function createMedicationRequest($data)
    {
        $medicationRequest = new MedicationRequest();

        $medicationRequest->setResourceType("MedicationRequest");
        $medicationRequest->setId($data['id']);
        $medicationRequest->setText($data['text']);
        $medicationRequest->setStatus($data['status']);
        $medicationRequest->setIntent($data['intent']);
        $medicationRequest->setPriority($data['priority']);
        $medicationRequest->setMedicationReference($data['medicationReference']);
        $medicationRequest->setSubject($data['subject']);
        $medicationRequest->setEncounter($data['encounter']);
        $medicationRequest->setAuthoredOn($data['authoredOn']);
        $medicationRequest->setRequester($data['requester']);
        $medicationRequest->setReasonCode($data['reasonCode']);
        $medicationRequest->setDosageInstruction($data['dosageInstruction']);

        return $medicationRequest;
    }

    /**
     * Uploads the MedicationRequest JSON to the specified API endpoint.
     *
     * @param MedicationRequest $medicationRequest
     * @return array
     */
    public static function uploadMedicationRequest($medicationRequest)
    {
        $url = API_URLS['MedicationRequest'];
        $username = API_USERNAME;
        $password = API_PASSWORD;

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Accept: application/json'
        ]);
        curl_setopt($ch, CURLOPT_USERPWD, "$username:$password");
        curl_setopt($ch, CURLOPT_POSTFIELDS, $medicationRequest->toJson());
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'httpCode' => $httpCode,
            'response' => $response
        ];
    }
}
