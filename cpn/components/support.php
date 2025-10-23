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
        font-size: 1rem; /* medium font size */
        padding: 20px;
    }
    .card {
        border-radius: 1rem;
        background-color: #ffffff;
        padding: 20px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        margin: auto;
    }
    .card-header {
        background-color: #e0e0e0;
        border-radius: 0.5rem;
        padding: 10px 14px;
        font-weight: 600;
        color: #333;
        margin-bottom: 15px;
        font-size: 1.05rem;
    }
    label {
        font-weight: 500;
        color: #333;
    }
    .checkbox-group label {
        display: block;
        margin-left: 10px;
        font-weight: normal;
    }
    .form-group {
        margin-bottom: 15px;
    }
    select.form-control,
    input.form-control {
        font-size: 1rem;
        padding: 6px 8px;
    }
    .btn-primary {
        font-size: 1rem;
        padding: 6px 12px;
    }
</style>
</head>
<body>

<div class="card">
    <div class="card-header">Referral and Next Steps</div>

    <?php
    // Start form
    echo "<div class='card-body'>";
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

    // Render questions 2 per row
    echo "<div class='row'>";
    $count = 0;
    foreach ($questions as $label => $field) {
        echo "<div class='col-md-6'><div class='form-group'>";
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

        echo "</div></div>";

        $count++;
        // Close and reopen row every 2 columns
        if ($count % 2 === 0) {
            echo "</div><div class='row'>";
        }
    }
    echo "</div>"; // close last row

    // Danger signs (checkboxes)
    $danger_signs = [
        "Severe vaginal bleeding",
        "Convulsions",
        "Severe headaches with blurred vision",
        "Severe abdominal pain",
        "Reduced fetal movement",
        "Swelling of the hands and face"
    ];

    echo "<div class='form-group mt-3'>";
    echo "<label>7. If danger signs are present, please select all that apply:</label>";
    echo "<div class='checkbox-group'>";
    foreach ($danger_signs as $sign) {
        echo "<label><input type='checkbox' name='danger_signs[]' value='" . htmlspecialchars($sign) . "'> $sign</label>";
    }
    echo "</div></div>";

    echo "</form>";
    echo "</div>";
    ?>

</div>

</body>
</html>
