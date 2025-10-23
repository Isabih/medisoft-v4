<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Dropdown options
$preg_locations = ['Intrauterine', 'Ectopic', 'Not visualized'];
$fetal_heart_options = ['Yes','No'];
$placenta_locations = ['Fundal','Anterior','Posterior','Low-lying','Placenta previa'];
$fetal_presentations = ['Cephalic','Breech','Transverse','Oblique'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Ultrasound Report - Second</title>
<link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
    background-color: #f4f4f4;
    font-family: Arial, sans-serif;
    font-size: 1rem;
    color: #333;
    padding: 20px;
}
.card {
    background-color: #ffffff;
    border-radius: 1rem;
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    display: flex;
    flex-direction: column;
    height: 550px; /* Fixed height for scroll */
    overflow: hidden;
}
.card-header {
    background-color: #e0e0e0;
    font-weight: 600;
    color: #333;
    text-align: center;
    padding: 10px;
    border-radius: 1rem 1rem 0 0;
}
.scroll-section {
    overflow-y: auto;
    overflow-x: hidden;
    flex-grow: 1;
    padding: 15px;
}
.form-group {
    margin-bottom: 12px;
}
label {
    font-weight: 500;
    color: #333;
}
select, input {
    font-size: 1rem;
}
</style>
</head>

<body class="bg-light p-4">
<div class="container-fluid py-4">
    <div class="card">
        <div class="card-header">
            ULTRASOUND REPORT
        </div>

        <div class="scroll-section">
            <div class="row g-3">

                <div class="col-md-6">
                    <?php
                    // Estimated Fetal Weight & Fetal Presentation
                    echo "<div class='form-row mb-2'>";
                    echo "<div class='form-group col-md-6'>
                            <label>Estimated Fetal Weight</label>
                            <input type='text' name='fetal_weight' class='form-control' placeholder='e.g., 2800 g'>
                          </div>";
                    echo "<div class='form-group col-md-6'>
                            <label>Fetal Presentation</label>
                            <select name='presentation' class='form-control' required>
                                <option value=''>-- Select --</option>";
                                foreach($fetal_presentations as $pres){ echo "<option>$pres</option>"; }
                    echo "</select></div>";
                    echo "</div>";

                    // FHR conditional
                    echo "<div class='form-row mb-2' id='fhrField' style='display:none;'>
                            <div class='form-group col-12'>
                                <label>If Yes, Specify FHR</label>
                                <input type='text' name='fhr_value' class='form-control' placeholder='e.g., 140 bpm'>
                            </div>
                          </div>";

                    // EDD
                    echo "<div class='form-row mb-2'>
                            <div class='form-group col-12'>
                                <label>Ultrasound Due Date (EDD)</label>
                                <input type='date' name='edd' class='form-control'>
                            </div>
                          </div>";
                    ?>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label>Visit Type</label>
                        <select class="form-control mb-2" id="visit_type" name="visit_type" required>
                            <option value="1">Routine ANC Checkup (Standard)</option>
                            <option value="2">Visit due to Health Concern (Non-standard)</option>
                            <option value="3">Continuing Care Visit (Non-Standard)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>If Visit type is Continuing Care (3)</label>
                        <input type="text" class="form-control" placeholder="Specify Health Concern Details">
                    </div>

                    <div class="form-group">
                        <label>Number of Visits During Pregnancy</label>
                        <select class="form-control mb-2" id="visit_number" name="visit_number" required>
                            <option value="1">First</option>
                            <option value="2">Second</option>
                            <option value="3">Third</option>
                            <option value="4">Fourth</option>
                            <option value="5">Fifth</option>
                            <option value="6">Sixth</option>
                            <option value="7">Seventh</option>
                            <option value="8">Eighth</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Followup Date</label>
                        <input type="date" class="form-control">
                    </div>
                    
                </div>

            </div>
        </div>
    </div>
</div>

<script>
function toggleFHRField() {
    document.getElementById("fhrField").style.display =
        document.getElementById("fetal_heart").value === "Yes" ? "block" : "none";
}
</script>

</body>
</html>
