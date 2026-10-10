<?php

require_once __DIR__ . '/../pojo/Observation.php';
require_once __DIR__ . '/../config/config.php';

class ObservationHandler
{
    /**
     * Creates an Observation object dynamically.
     *
     * @param array $data
     * @return Observation
     */
    public static function createObservation($data)
    {
        $observation = new Observation();

        // Set default or static values
        $observation->setResourceType("Observation");
        $observation->setStatus($data['status'] ?? "final");

        // Set dynamic values
        $observation->setId($data['id'] ?? uniqid());
        $observation->setText($data['text'] ?? ["status" => "generated", "div" => "<div>Observation</div>"]);
        $observation->setContained($data['contained'] ?? []);
        $observation->setCategory($data['category']);
        $observation->setCode($data['code']);
        $observation->setSubject($data['subject']);
        $observation->setEncounter($data['encounter']);
        $observation->setEffectiveDateTime($data['effectiveDateTime']);
        $observation->setIssued($data['issued']);
        $observation->setValueCodeableConcept($data['valueCodeableConcept']);

        return $observation;
    }

    /**
     * Uploads the Observation JSON to the specified API endpoint.
     *
     * @param Observation $observation
     * @return array
     */
    public static function uploadObservation($observation)
    {
        $url = API_URLS['Observation'];
        $username = API_USERNAME;
        $password = API_PASSWORD;

        // Convert to JSON
        $payload = $observation->toJson();

        // Initialize cURL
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

        // Execute request and handle response
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new Exception("cURL Error: " . $error);
        }

        return [
            'httpCode' => $httpCode,
            'response' => $response
        ];
    }
}
