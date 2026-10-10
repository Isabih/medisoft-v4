<?php
require_once 'includes/OpenMRSApi.php';

$patientUuid = $_GET['patient_uuid'] ?? '';
if (empty($patientUuid)) {
    die('Patient UUID required');
}

$openMRS = new OpenMRSApi();

// Get patient details
$patientResult = $openMRS->getPatient($patientUuid);
if (!$patientResult['success']) {
    die('Failed to retrieve patient');
}

$patient = $patientResult['patient'];
$patientName = '';
if (isset($patient['person']['preferredName'])) {
    $name = $patient['person']['preferredName'];
    $patientName = trim(($name['givenName'] ?? '') . ' ' . ($name['middleName'] ?? '') . ' ' . ($name['familyName'] ?? ''));
}

echo "<h2>Patient: " . htmlspecialchars($patientName) . "</h2>";
echo "<p>UUID: " . htmlspecialchars($patientUuid) . "</p>";

// Get patient observations
try {
    $response = $openMRS->makeRequest('/obs?patient=' . $patientUuid . '&v=full');
    $observations = $response['results'] ?? [];
    
    echo "<h3>All Observations (" . count($observations) . "):</h3>";
    
    if (empty($observations)) {
        echo "<p>No observations found for this patient.</p>";
    } else {
        echo "<table border='1' cellpadding='10'>";
        echo "<tr><th>Concept</th><th>Value</th><th>Date</th><th>Encounter Type</th></tr>";
        foreach ($observations as $obs) {
            echo "<tr>";
            echo "<td><strong>" . htmlspecialchars($obs['concept']['display'] ?? 'Unknown') . "</strong><br>";
            echo "<small>" . htmlspecialchars($obs['concept']['uuid'] ?? '') . "</small></td>";
            
            $value = '';
            if (isset($obs['value']['display'])) {
                $value = $obs['value']['display'];
            } elseif (isset($obs['value'])) {
                $value = is_array($obs['value']) ? json_encode($obs['value']) : $obs['value'];
            }
            echo "<td>" . htmlspecialchars($value) . "</td>";
            
            echo "<td>" . htmlspecialchars($obs['obsDatetime'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($obs['encounter']['encounterType']['display'] ?? 'N/A') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Check specifically for insurance observation
    echo "<hr><h3>Insurance-Related Observations:</h3>";
    $hasInsurance = false;
    foreach ($observations as $obs) {
        $conceptName = strtolower($obs['concept']['display'] ?? '');
        if (strpos($conceptName, 'insurance') !== false) {
            $hasInsurance = true;
            echo "<div style='background: #d4edda; padding: 10px; margin: 10px 0; border: 1px solid #c3e6cb;'>";
            echo "<strong>" . htmlspecialchars($obs['concept']['display']) . "</strong><br>";
            echo "Value: " . htmlspecialchars($obs['value']['display'] ?? $obs['value'] ?? 'N/A') . "<br>";
            echo "Encounter: " . htmlspecialchars($obs['encounter']['encounterType']['display'] ?? 'N/A') . "<br>";
            echo "Date: " . htmlspecialchars($obs['obsDatetime'] ?? '');
            echo "</div>";
        }
    }
    
    if (!$hasInsurance) {
        echo "<p style='color: red;'>⚠️ No insurance observations found!</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>
