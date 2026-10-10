<?php
require_once('../../../tcpdf/tcpdf.php');
require_once __DIR__ . '/../../../config/hie.php'; // Adjust as needed

$api_url = $hie_url.'/shr/Encounter?searchSet=ANY&value=250221-0513-7058&page=1&size=1000000';

// Fetch API Data with Basic Auth
// Fetch API Data with Basic Auth
$context = stream_context_create([
  "http" => [
      "header" => "Authorization: Basic " . base64_encode("$hie_username:$hie_password")
  ]
]);

$response = file_get_contents($api_url, false, $context);
$data = json_decode($response, true);

// Extract Encounter Data
$encounters = [];
if (isset($data['entry'])) {
  foreach ($data['entry'] as $entry) {
      if (isset($entry['resource']['id']) && isset($entry['resource']['type'][0]['coding'][0]['display'])) {
          $encounters[] = [
              'id' => $entry['resource']['id'],
              'display' => $entry['resource']['type'][0]['coding'][0]['display']
          ];
      }
  }
}

// Display Encounters in Browser
echo "<h2>Encounter Report</h2>";
foreach ($encounters as $index => $encounter) {
  echo "<p><b>Encounter " . ($index + 1) . ":</b> " . htmlspecialchars($encounter['display']) . "<br>";
  echo "<b>Resource ID:</b> " . htmlspecialchars($encounter['id']) . "</p>";
}

// Provide PDF Download Link
echo "<br><a href='generate_pdf.php' target='_blank'>Download PDF</a>";
?>
