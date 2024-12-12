<?php
require_once '../pojo/Observation.php';
require_once '../config/config.php';

class ObservationHandler
{
    public static function createObservation($data)
    {
        $observation = new Observation();
        $observation->setResourceType("Observation");
        $observation->setId($data['id']);
        $observation->setText($data['text']);
        $observation->setContained($data['contained']);
        $observation->setStatus($data['status']);
        $observation->setCategory($data['category']);
        $observation->setCode($data['code']);
        $observation->setSubject($data['subject']);
        $observation->setEncounter($data['encounter']);
        $observation->setEffectiveDateTime($data['effectiveDateTime']);
        $observation->setIssued($data['issued']);
        $observation->setValueCodeableConcept($data['valueCodeableConcept']);

        return $observation;
    }

    public static function uploadObservation($observation)
    {
        $url = API_URLS['Observation'];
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
        curl_setopt($ch, CURLOPT_POSTFIELDS, $observation->toJson());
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
