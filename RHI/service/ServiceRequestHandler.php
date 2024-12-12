<?php
require_once '../pojo/ServiceRequest.php';
require_once '../config/config.php';

class ServiceRequestHandler
{
    public static function createServiceRequest($data)
    {
        $serviceRequest = new ServiceRequest();

        $serviceRequest->setResourceType("ServiceRequest");
        $serviceRequest->setId($data['id']);
        $serviceRequest->setText($data['text']);
        $serviceRequest->setStatus($data['status']);
        $serviceRequest->setIntent($data['intent']);
        $serviceRequest->setCode($data['code']);
        $serviceRequest->setSubject($data['subject']);
        $serviceRequest->setEncounter($data['encounter']);
        $serviceRequest->setOccurrencePeriod($data['occurrencePeriod']);
        $serviceRequest->setRequester($data['requester']);

        return $serviceRequest;
    }

    public static function uploadServiceRequest($serviceRequest)
    {
        $url = API_URLS['ServiceRequest'];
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
        curl_setopt($ch, CURLOPT_POSTFIELDS, $serviceRequest->toJson());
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
