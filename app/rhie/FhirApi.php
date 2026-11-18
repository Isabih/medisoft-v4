<?php
class ApiHelper
{
  private $url;
  private $username;
  private $password;

  public function __construct($url, $username, $password)
  {
    $this->url = $url;
    $this->username = $username;
    $this->password = $password;
  }

  public function post($endpoint, $data)
  {
    $ch = curl_init("{$this->url}/shr/{$endpoint}");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
      'Content-Type: application/json',
      'Accept: application/json'
    ]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_USERPWD, "{$this->username}:{$this->password}");
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
      'success' => $httpCode == 201,
      'response' => $response,
      'status' => $httpCode
    ];
  }
}


class FhirApi
{
  public static function upload($resourceType, $data)
  {
    include __DIR__ . '/hie_credential.php';
    $url = "$hie_url/shr/$resourceType";

    $ch = curl_init($url);
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_POST => true,
      CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Accept: application/json'
      ],
      CURLOPT_SSL_VERIFYHOST => false,
      CURLOPT_SSL_VERIFYPEER => false,
      CURLOPT_USERPWD => "$hie_username:$hie_password",
      CURLOPT_POSTFIELDS => json_encode($data)
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
      'success' => $httpCode == 201,
      'response' => $response,
      'info_code' => $httpCode
    ];
  }
}
