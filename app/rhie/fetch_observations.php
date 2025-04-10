<?php
require '../../encounters/hie_credential.php';

if (!isset($_GET['encounter_id']) || empty($_GET['encounter_id'])) {
    echo "<p class='text-danger'>Invalid Encounter ID</p>";
    exit;
}

$encounterId = $_GET['encounter_id'];

function fetchApiData($url)
{
    global $hie_username, $hie_password;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
    curl_setopt($ch, CURLOPT_USERPWD, "$hie_username:$hie_password");
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return ($httpCode === 200) ? json_decode($response, true) : [];
}

// Fetch Observations
$observationsUrl = "$hie_url/shr/Observation?searchSet=encounter&value=" . urlencode($encounterId);
$observationsData = fetchApiData($observationsUrl);

// Debugging: Check API Response
if (empty($observationsData) || !isset($observationsData['entry'])) {
    echo "<p>No Observations found for this encounter.</p>";
    exit;
}
?>

<table class="table table-sm table-bordered">
    <thead class="thead-white">
        <tr>
            <th colspan="4" class="text-center">Patient Observations</th>
        </tr>
        <!-- <tr>
            <th colspan="4" class="text-center">Encounter ID: <?= htmlspecialchars($encounterId) ?></th>
        </tr> -->
        <tr>
            <th>#</th>
            <th>Code</th>
            <th>Result</th>
            <th>Effective Date & Time</th>
        </tr>
    </thead>
    <tbody>
        <?php $j = 1; ?>
        <?php foreach ($observationsData['entry'] as $obsEntry): ?>
            <?php $observation = $obsEntry['resource']; ?>
            <tr>
                <td><?= $j++ ?></td>
                <td><?= htmlspecialchars($observation['code']['coding'][0]['display'] ?? "N/A") ?></td>
                <td>
                    <?= isset($observation['valueCodeableConcept'])
                        ? htmlspecialchars($observation['valueCodeableConcept']['coding'][0]['display'] ?? "N/A")
                        : htmlspecialchars($observation['valueQuantity']['value'] ?? "N/A") ?>
                </td>
                <td><?= htmlspecialchars($observation['effectiveDateTime'] ?? "N/A") ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
