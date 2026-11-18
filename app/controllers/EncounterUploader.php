<?php
require_once __DIR__ . '/../rhie/FHIRUploader.php';

class EncounterUploader
{
  private $conn, $hie_url, $username, $password;

  public function __construct($conn, $hie_url, $username, $password)
  {
    $this->conn = $conn;
    $this->hie_url = $hie_url;
    $this->username = $username;
    $this->password = $password;
  }

  public function runBatchUpload($data)
  {
    $stmt = $this->conn->query("SELECT hc, fosaid FROM address WHERE address_id = 1");
    $locationData = $stmt->fetch(PDO::FETCH_ASSOC);
    $hc = $locationData['hc'];
    $fosaid = formatNumber($locationData['fosaid']);

    $fhirUploader = new FHIRUploader($this->hie_url, $this->username, $this->password);
    $bundle = $fhirUploader->createFHIRBundle($data, $hc, $fosaid);

    // Optionally send or simulate
    $result = $fhirUploader->sendBundle($bundle);

    return [
      'success' => true,
      'message' => 'FHIR bundle processed',
      'bundle_preview' => $bundle,
      'upload_result' => $result
    ];
  }
}

// Function to format the number (moved outside the class or can be placed globally)
function formatNumber($num)
{
  return str_pad($num, 4, "0", STR_PAD_LEFT);
}
