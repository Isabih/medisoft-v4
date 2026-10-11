<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../pojo/Encounter.php';


// class EncounterHandler
// {
//     public static function createEncounter($data)
//     {
//         $encounter = new Encounter();

//         $encounter->setResourceType("Encounter");
//         $encounter->setId($data['id']);
//         $encounter->setMeta($data['meta']);
//         $encounter->setText($data['text']);
//         $encounter->setContained($data['contained']);
//         $encounter->setStatus($data['status']);
//         $encounter->setClass($data['class']);
//         $encounter->setType($data['type']);
//         $encounter->setSubject($data['subject']);
//         $encounter->setParticipant($data['participant']);
//         $encounter->setPeriod($data['period']);
//         $encounter->setLocation($data['location']);

//         return $encounter;
//     }

//     public static function uploadEncounter($encounter)
//     {
//         $url = API_URLS['Encounter'];
//         $username = API_USERNAME;
//         $password = API_PASSWORD;

//         $ch = curl_init($url);
//         curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
//         curl_setopt($ch, CURLOPT_POST, true);
//         curl_setopt($ch, CURLOPT_HTTPHEADER, [
//             'Content-Type: application/json',
//             'Accept: application/json'
//         ]);
//         curl_setopt($ch, CURLOPT_USERPWD, "$username:$password");
//         curl_setopt($ch, CURLOPT_POSTFIELDS, $encounter->toJson());
//         curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
//         curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

//         $response = curl_exec($ch);
//         $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
//         curl_close($ch);

//         return [
//             'httpCode' => $httpCode,
//             'response' => $response
//         ];
//     }
// }
class EncounterHandler
{
    public static function processAndUploadEncounter($encounter)
    {
        // Convert POJO to JSON
        $payload = $encounter->toJson();

        // API details
        $url = API_URLS['Encounter'];
        $username = API_USERNAME;
        $password = API_PASSWORD;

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

        // Execute request
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // Return server response
        return [
            'httpCode' => $httpCode,
            'response' => $response
        ];
    }
}