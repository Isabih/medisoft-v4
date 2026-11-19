<?php

require_once __DIR__ . '/../pojo/MedicationRequest.php';
require_once __DIR__ . '/../config/config.php';

class MedicationRequestHandler
{
    /**
     * Creates a MedicationRequest object and sets data dynamically.
     *
     * @param array $data
     * @return MedicationRequest
     */
    public static function createMedicationRequest($data)
    {
        $medicationRequest = new MedicationRequest();

        // Set default or static values
        $medicationRequest->setResourceType("MedicationRequest");
        $medicationRequest->setIntent("order");
        $medicationRequest->setPriority("routine");

        // Set dynamic values from $data
        $medicationRequest->setId($data['id'] ?? uniqid());
        $medicationRequest->setText($data['text'] ?? ["status" => "generated", "div" => "<div>MedicationRequest</div>"]);
        $medicationRequest->setStatus($data['status']);
        $medicationRequest->setMedicationReference($data['medicationReference']);
        $medicationRequest->setSubject($data['subject']);
        $medicationRequest->setEncounter($data['encounter']);
        $medicationRequest->setAuthoredOn($data['authoredOn']);
        $medicationRequest->setRequester($data['requester']);
        $medicationRequest->setDosageInstruction($data['dosageInstruction'] ?? []);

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

        // Convert to JSON
        $payload = $medicationRequest->toJson();

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Accept: application/json'
        ]);
        curl_setopt($ch, CURLOPT_USERPWD, "$username:$password");
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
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
