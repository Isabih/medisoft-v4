<?php
$url = 'http://localhost/hie/hivcare/api/index.php?route=clients';
$data = json_encode([
    'givenName' => 'Test',
    'familyName' => 'Client',
    'sex' => 'Female',
    'dob' => '2000-01-01',
    'phone' => '0780000000',
    'nationalId' => '1198880000000000',
    'upid' => '240501-1234-5678',
    'service' => 'HIV Follow-up',
    'sendToWaitingService' => 'HIV Follow-up'
]);

$options = [
    'http' => [
        'method'  => 'POST',
        'header'  => "Content-Type: application/json\r\n" .
                     "Accept: application/json\r\n",
        'content' => $data,
        'ignore_errors' => true // to get response even on 4xx/5xx
    ]
];

$context  = stream_context_create($options);
$result = file_get_contents($url, false, $context);

echo "HTTP Code: " . $http_response_header[0] . "\n";
echo "Response: " . $result . "\n";
