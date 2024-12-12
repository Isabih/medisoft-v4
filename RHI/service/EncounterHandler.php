<?php
require_once '../pojo/Encounter.php';
require_once '../config/config.php';

class EncounterHandler
{
    public static function createEncounter($data)
    {
        $encounter = new Encounter();

        $encounter->setResourceType("Encounter");
        $encounter->setId($data['id']);
        $encounter->setMeta($data['meta']);
        $encounter->setText($data['text']);
        $encounter->setContained($data['contained']);
        $encounter->setStatus($data['status']);
        $encounter->setClass($data['class']);
        $encounter->setType($data['type']);
        $encounter->setSubject($data['subject']);
        $encounter->setParticipant($data['participant']);
        $encounter->setPeriod($data['period']);
        $encounter->setLocation($data['location']);

        return $encounter;
    }

    public static function uploadEncounter($encounter)
    {
        $url = API_URLS['Encounter'];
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
        curl_setopt($ch, CURLOPT_POSTFIELDS, $encounter->toJson());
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
