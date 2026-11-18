<?php
// API Credentials
$username = 'your_username';
$password = 'your_password';

// Get Resource ID from URL Parameter
$resourceId = isset($_GET['resourceId']) ? $_GET['resourceId'] : '';

if (!$resourceId) {
    die("No resource ID provided.");
}

// API URL for Observations
$api_url = "https://devhie.moh.gov.rw:5000/shr/Observation?searchSet=Encounter&value=$resourceId&page=1&size=10";

// Fetch Data from API
$context = stream_context_create([
    "http" => [
        "header" => "Authorization: Basic " . base64_encode("$username:$password")
    ]
]);

$response = file_get_contents($api_url, false, $context);
$data = json_decode($response, true);

// Extract Observations
$observations = [];
if (isset($data['entry'])) {
    foreach ($data['entry'] as $entry) {
        if (
            isset($entry['resource']['code']['coding'][0]['display']) &&
            isset($entry['resource']['effectiveDateTime']) &&
            isset($entry['resource']['valueCodeableConcept']['coding'][0]['display'])
        ) {
            $observations[] = [
                'title' => $entry['resource']['code']['coding'][0]['display'],
                'date' => $entry['resource']['effectiveDateTime'],
                'result' => $entry['resource']['valueCodeableConcept']['coding'][0]['display']
            ];
        }
    }
}

// Display Observations in a Table
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Observations Report</title>
    <style>
        body { font-family: Arial, sans-serif; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f4f4f4; }
    </style>
</head>
<body>
    <h2>Observations Report for Encounter ID: <?php echo htmlspecialchars($resourceId); ?></h2>

    <?php if (!empty($observations)) { ?>
        <table>
            <tr>
                <th>Title</th>
                <th>Date</th>
                <th>Result</th>
            </tr>
            <?php foreach ($observations as $obs) { ?>
                <tr>
                    <td><?php echo htmlspecialchars($obs['title']); ?></td>
                    <td><?php echo htmlspecialchars($obs['date']); ?></td>
                    <td><?php echo htmlspecialchars($obs['result']); ?></td>
                </tr>
            <?php } ?>
        </table>
    <?php } else { ?>
        <p>No observations found.</p>
    <?php } ?>
</body>
</html>
