<?php

require_once __DIR__ . '/../pojo/ServiceRequest.php';
require_once __DIR__ . '/../config/config.php';

class ServiceRequestHandler
{
    /**
     * Creates a ServiceRequest object from input data.
     *
     * @param array $data
     * @return ServiceRequest
     */
    public static function createServiceRequest($data)
    {
        $serviceRequest = new ServiceRequest();

        // Set default or static values
        $serviceRequest->setResourceType("ServiceRequest");
        $serviceRequest->setIntent("order");

        // Set dynamic values from $data
        $serviceRequest->setId($data['id'] ?? uniqid());
        $serviceRequest->setText($data['text'] ?? ["status" => "generated", "div" => "<div>ServiceRequest</div>"]);
        $serviceRequest->setStatus($data['status']);
        $serviceRequest->setCode($data['code']);
        $serviceRequest->setSubject($data['subject']);
        $serviceRequest->setEncounter($data['encounter']);
        $serviceRequest->setOccurrencePeriod($data['occurrencePeriod']);
        $serviceRequest->setRequester($data['requester']);

        return $serviceRequest;
    }

    /**
     * Uploads the ServiceRequest JSON to the specified API endpoint.
     *
     * @param ServiceRequest $serviceRequest
     * @return array
     */
    public static function uploadServiceRequest($serviceRequest)
    {
        $url = API_URLS['ServiceRequest'];
        $username = API_USERNAME;
        $password = API_PASSWORD;

        // Convert to JSON
        $payload = $serviceRequest->toJson();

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
