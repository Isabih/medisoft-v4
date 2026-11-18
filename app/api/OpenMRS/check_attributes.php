<?php
require_once 'includes/OpenMRSApi.php';

$openMRS = new OpenMRSApi();

echo "<h2>Available Person Attribute Types:</h2>";
$attributeTypes = $openMRS->getPersonAttributeTypes();

if (empty($attributeTypes)) {
    echo "<p>No person attribute types found!</p>";
} else {
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>UUID</th><th>Display Name</th><th>Description</th><th>Format</th></tr>";
    foreach ($attributeTypes as $type) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($type['uuid']) . "</td>";
        echo "<td><strong>" . htmlspecialchars($type['display']) . "</strong></td>";
        echo "<td>" . htmlspecialchars($type['description'] ?? '') . "</td>";
        echo "<td>" . htmlspecialchars($type['format'] ?? '') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

echo "<hr>";
echo "<h2>Check if billing module expects specific observation:</h2>";
echo "<p>The billing module might be looking for insurance in:</p>";
echo "<ul>";
echo "<li>A specific person attribute type (none found above)</li>";
echo "<li>An observation with the RWANDA INSURANCE TYPE concept</li>";
echo "<li>A specific encounter type or form</li>";
echo "</ul>";
?>
