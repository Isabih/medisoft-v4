<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Referral and Next Steps</title>
<link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">

<style>
    body {
        background-color: #f8f9fa;
        font-family: Arial, sans-serif;
        font-size: 0.85rem;
        padding: 20px;
    }
    .card {
        border-radius: 1rem;
        background-color: #f5f5f5;
        padding: 15px 20px;
        margin: auto;
        height: 500px;
        display: flex;
        flex-direction: column;
    }
    .card-header {
        background-color: #e0e0e0;
        border-radius: 0.5rem;
        padding: 8px 15px;
        font-weight: 600;
        color: #333;
        margin-bottom: 10px;
    }
    .scrollable-section {
        overflow-y: auto;
        flex-grow: 1;
        padding-right: 10px;
    }
    label {
        font-weight: 500;
        color: #333;
    }
    .form-group {
        margin-bottom: 10px;
    }
    .checkbox-group label {
        display: block;
        margin-left: 10px;
        font-weight: normal;
    }
    .btn-primary {
        font-size: 0.85rem;
        padding: 5px 12px;
    }
</style>
</head>
<body>

<div class="card">
    <div class="card-header">Referral and Next Steps</div>

    <?php
    // Success message
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        echo "<div class='alert alert-success p-2 mb-2'>✅ Referral and Next Steps Saved Successfully!</div>";

        // Show submitted data (for debug/demo)
        echo "<div class='p-2 mb-2' style='background:#fff;border-radius:5px;'>";
        echo "<strong>Submitted Data:</strong><br>";
        foreach ($_POST as $key => $value) {
            if (is_array($value)) {
                echo htmlspecialchars($key) . ": " . implode(', ', array_map('htmlspecialchars', $value)) . "<br>";
            } else {
                echo htmlspecialchars($key) . ": " . htmlspecialchars($value) . "<br>";
            }
        }
        echo "</div>";
    }

    // Start form
    echo "<div class='scrollable-section'>";
    echo "<form method='POST'>";

    // Helper arrays
    $yes_no = ['' => '-- Select --', 'Yes' => 'Yes', 'No' => 'No'];
    $questions = [
        '1. Was the patient referred?' => ['type' => 'select', 'name' => 'was_referred', 'options' => $yes_no],
        '2. When was the referral decision made?' => ['type' => 'datetime', 'name' => 'referral_decision_time'],
        '3. When did the ambulance arrive?' => ['type' => 'datetime', 'name' => 'ambulance_arrival_time'],
        '4. When did the patient arrive at the referral destination?' => ['type' => 'datetime', 'name' => 'patient_arrival_time'],
        '5. Were there qualified personnel on the ambulance to provide assistance?' => ['type' => 'select', 'name' => 'qualified_personnel', 'options' => $yes_no],
        '6. Upon arrival, was there a qualified health provider ready to support?' => ['type' => 'select', 'name' => 'qualified_provider', 'options' => $yes_no]
    ];

    // Render questions dynamically
    foreach ($questions as $label => $field) {
        echo "<div class='form-group'>";
        echo "<label>{$label}</label>";

        if ($field['type'] === 'select') {
            echo "<select name='{$field['name']}' class='form-control' required>";
            foreach ($field['options'] as $val => $text) {
                echo "<option value='" . htmlspecialchars($val) . "'>$text</option>";
            }
            echo "</select>";
        } elseif ($field['type'] === 'datetime') {
            echo "<input type='datetime-local' name='{$field['name']}' class='form-control'>";
        }

        echo "</div>";
    }

    // Danger signs (checkboxes)
    $danger_signs = [
        "Severe vaginal bleeding",
        "Convulsions",
        "Severe headaches with blurred vision",
        "Severe abdominal pain",
        "Reduced fetal movement",
        "Swelling of the hands and face"
    ];

    echo "<div class='form-group'>";
    echo "<label>7. If danger signs are present, please select all that apply:</label>";
    echo "<div class='checkbox-group'>";
    foreach ($danger_signs as $sign) {
        echo "<label><input type='checkbox' name='danger_signs[]' value='" . htmlspecialchars($sign) . "'> $sign</label>";
    }
    echo "</div></div>";

    // Submit button
    echo "<button type='submit' class='btn btn-primary btn-sm mt-2'>Save Referral Data</button>";

    echo "</form>";
    echo "</div>";
    ?>

</div>

</body>
</html>
